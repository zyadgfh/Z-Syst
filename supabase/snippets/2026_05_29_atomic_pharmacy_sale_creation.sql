-- Historical backup of Supabase Dashboard SQL Snippet
-- Name: Atomic Pharmacy Sale Creation with Inventory Checks
-- Cloud Snippet ID: 53b3ad29-edeb-43a5-ac17-39f1bbb3f2cb
-- Project: Z-Syst (atvttthrqsybjjwrbiyl)
-- Saved Date: 2026-05-29T21:49:05Z
--
-- IMPORTANT SCHEMA-DRIFT WARNING (audited 2026-12-24):
-- This snippet targets an earlier prototype table/column layout (`pharmacy_id`,
-- `inventory`, `sale_items`, `medicine_id`) and MUST NOT be executed directly
-- against the current production schema (which uses `business_id`, `sales`,
-- `sale_details`, `products`, and `batch_lots`). Preserved here for reference.

-- 1. Atomic Sale Transaction (Prevents overselling)
CREATE OR REPLACE FUNCTION create_sale_with_items(
  p_pharmacy_id UUID,
  p_user_id UUID,
  p_items JSONB,
  p_payment_method TEXT,
  p_prescription_id UUID DEFAULT NULL
)
RETURNS JSONB AS $$
DECLARE
  v_sale_id UUID := gen_random_uuid();
  v_invoice_number TEXT;
  v_subtotal DECIMAL := 0;
  v_vat DECIMAL := 0;
  v_grand_total DECIMAL;
  v_item JSONB;
BEGIN
  v_invoice_number := 'INV-' || TO_CHAR(NOW(), 'YYYYMMDD') || '-' || LPAD((SELECT COUNT(*)+1 FROM sales WHERE pharmacy_id = p_pharmacy_id AND created_at::date = CURRENT_DATE)::TEXT, 4, '0');

  -- Insert Sale
  INSERT INTO sales (id, invoice_number, pharmacy_id, user_id, prescription_id, payment_method, status, created_at)
  VALUES (v_sale_id, v_invoice_number, p_pharmacy_id, p_user_id, p_prescription_id, p_payment_method, 'completed', NOW());

  -- Process each item atomically
  FOR v_item IN SELECT * FROM jsonb_array_elements(p_items)
  LOOP
    -- Deduct stock & validate
    UPDATE inventory
    SET quantity = quantity - (v_item->>'quantity')::INT,
        updated_at = NOW()
    WHERE id = (v_item->>'inventoryId')::UUID
      AND quantity >= (v_item->>'quantity')::INT
      AND status != 'expired';

    IF NOT FOUND THEN
      RAISE EXCEPTION 'INSUFFICIENT_STOCK_OR_EXPIRED';
    END IF;

    -- Insert sale item
    INSERT INTO sale_items (id, sale_id, inventory_id, quantity, unit_price, total_price, batch_number)
    VALUES (gen_random_uuid(), v_sale_id, (v_item->>'inventoryId')::UUID, (v_item->>'quantity')::INT, (v_item->>'unitPrice')::DECIMAL, ((v_item->>'quantity')::INT * (v_item->>'unitPrice')::DECIMAL), 'AUTO');

    v_subtotal := v_subtotal + ((v_item->>'quantity')::INT * (v_item->>'unitPrice')::DECIMAL);
  END LOOP;

  v_vat := v_subtotal * 0.15;
  v_grand_total := v_subtotal + v_vat;

  UPDATE sales SET subtotal = v_subtotal, vat_amount = v_vat, grand_total = v_grand_total WHERE id = v_sale_id;

  RETURN jsonb_build_object('id', v_sale_id, 'invoice_number', v_invoice_number, 'grand_total', v_grand_total);
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- 2. Real-time Inventory Search Index
CREATE INDEX idx_inventory_search ON inventory USING gin(to_tsvector('arabic', medicine_id::TEXT));

-- 3. Alerts Generator
CREATE OR REPLACE FUNCTION get_inventory_alerts(p_pharmacy_id UUID)
RETURNS TABLE (low_stock JSONB, expiring_soon JSONB) AS $$
BEGIN
  RETURN QUERY SELECT
    jsonb_agg(i) FILTER (WHERE i.quantity <= i.min_stock_level AND i.status != 'expired'),
    jsonb_agg(i) FILTER (WHERE i.expiry_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '30 days' AND i.status != 'expired')
  FROM inventory i WHERE pharmacy_id = p_pharmacy_id;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;
