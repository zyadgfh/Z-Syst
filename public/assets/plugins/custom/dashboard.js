// PRINT TOP DATA
getDashboardData();
function getDashboardData() {
    var url = $('#get-dashboard').val();
    $.ajax({
        type: "GET",
        url: url,
        dataType: "json",
        success: function (res) {
            $('#total_businesses').text(res.total_businesses);
            $('#expired_businesses').text(res.expired_businesses);
            $('#plan_subscribes').text(res.plan_subscribes);
            $('#business_categories').text(res.business_categories);
            $('#total_plans').text(res.total_plans);
            $('#total_staffs').text(res.total_staffs);
        }
    });
}

// PRINT TOP DATA END

$(document).ready(function() {
    getYearlySubscriptions();
    bestPlanSubscribes();
})


// Subscription Plan chart start

$('.overview-year').on('change', function () {
    let year = $(this).val();
    bestPlanSubscribes(year);
});

let userOverView = false;

function bestPlanSubscribes(year = new Date().getFullYear()) {
    if (userOverView) {
        userOverView.destroy();
    }

    let url = $('#get-plans-overview').val();
    $.ajax({
        url: url += '?year=' + year,
        type: 'GET',
        dataType: 'json',

        success: function (res) {
            var labels = [];
            var data = [];
            var colors = ["#019981", "#E86A09", "#2CE78D", "#0079CE"]; // Define colors for plans
            var backgroundColors = [];
            var borderColors = [];

            $(".subscription-plans").html(""); // Clear existing plans

            if (res.length > 0) {
                // If data exists, display only dynamic plans with solid colors (no transparency)
                res.forEach((planData, index) => {
                    var label = `${planData.plan.subscriptionName}: ${planData.plan_count}`;
                    labels.push(label);

                    // Prevent 0 values from disappearing
                    var count = planData.plan_count > 0 ? planData.plan_count : 0.1;
                    data.push(count);

                    let planColor = colors[index % colors.length]; // Assign color dynamically

                    // Apply full colors without transparency for both cases

                    backgroundColors.push(planData.plan_count > 0 ? planColor + "4D" : planColor + "10"); // Light transparency for 0
                    borderColors.push(planColor);

                    let planElement = `
                        <div class="d-flex align-items-center justify-content-center gap-1">
                            <div class="circle plan-indicator" style="background-color: ${planColor};"></div>
                            <p>${planData.plan.subscriptionName}: <strong>${planData.plan_count}</strong></p>
                        </div>
                    `;
                    $(".subscription-plans").append(planElement);
                });
            } else {
                // If no data, show default plans with solid colors
                var defaultPlans = [
                    { subscriptionName: "Free", count: 0 },
                    { subscriptionName: "Standard", count: 0 },
                    { subscriptionName: "Premium", count: 0 },
                ];

                defaultPlans.forEach((plan, index) => {
                    var label = `${plan.subscriptionName}: ${plan.count}`;
                    labels.push(label);

                    // Ensure colors show up even if values are 0
                    var count = plan.count > 0 ? plan.count : 0.1;
                    data.push(count);


                    let planColor = colors[index % colors.length]; // Assign color dynamically
                    backgroundColors.push(planColor + "4D"); // Super light transparent color for 0
                    borderColors.push(planColor);

                    let planElement = `
                        <div class="d-flex align-items-center justify-content-center gap-1">
                            <div class="circle plan-indicator" style="background-color: ${planColor};"></div>
                            <p>${plan.subscriptionName}: <strong>${plan.count}</strong></p>
                        </div>
                    `;
                    $(".subscription-plans").append(planElement);
                });
            }

            let inMonths = $("#plans-chart");
            userOverView = new Chart(inMonths, {
                type: 'polarArea',
                data: {
                    labels: labels,
                    datasets: [{
                        label: "Total Users",
                        borderWidth: 1,
                        data: data,
                        backgroundColor: backgroundColors, // Use solid colors
                        borderColor: borderColors,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 10
                            },
                            display: false
                        },
                        tooltip: {
                            mode: "index",
                            intersect: false,
                            backgroundColor: "white",
                            titleColor: "black",
                            bodyColor: "black",
                            borderWidth: 2,
                            shadowOffsetX: 3,
                            shadowOffsetY: 3,
                            shadowBlur: 6,
                            shadowColor: "rgba(0, 0, 0, 0.2)",
                        },
                    },
                    scales: {
                        r: {
                            ticks: {
                                display: true
                            },
                            grid: {
                                display: true
                            }
                        }
                    },
                }
            });
        }
        ,
        error: function (xhr, textStatus, errorThrown) {
            console.log('Error fetching user overview data: ' + textStatus);
        }
    });
}

// Subscription Plan chart start End

// Financial Overview Start Here

$('.yearly-statistics').on('change', function () {
    let year = $(this).val();
    getYearlySubscriptions(year);
});


// Month names and the money unit come from the page itself: the server writes
// window.ZSystDisplay from config/display.php, so the chart prints the same
// language and the same currency as the table beside it. No month name and no
// currency symbol is hardcoded here any more — that is how "$" survived on a
// dashboard that sells in EGP.
function displayMonths(style) {
    const fallback = {
        short: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        long: ['January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'],
    };
    const payload = window.ZSystDisplay || {};
    const months = (payload.months || {})[style];

    return Array.isArray(months) && months.length === 12 ? months : fallback[style];
}

function displayCurrency() {
    const payload = (window.ZSystDisplay || {}).currency || {};

    return {
        code: payload.code || '',
        symbol: payload.symbol || '',
        position: payload.position === 'right' ? 'right' : 'left',
        unit: payload.unit === 'code' ? 'code' : 'symbol',
    };
}

// The same rule PHP's currency_format() applies: a symbol sits flush against the
// amount, a code is separated by one space, and the side is the setting's.
function withCurrencyUnit(text) {
    const currency = displayCurrency();
    const unit = currency.unit === 'code' ? currency.code : currency.symbol;
    const spaced = currency.unit === 'code';

    if (currency.position === 'right') {
        return spaced ? text + ' ' + unit : text + unit;
    }

    return spaced ? unit + ' ' + text : unit + text;
}

function formatMoney(amount) {
    const value = Number(amount) || 0;
    const text = Number.isInteger(value) ? String(value) : value.toFixed(2);

    return withCurrencyUnit(text);
}

// Axis ticks keep the thousands separators they always had; only the unit and
// its side changed.
function formatAxisTick(value) {
    return withCurrencyUnit(Number(value).toLocaleString());
}

function getYearlySubscriptions(year = new Date().getFullYear()) {
    var url = $('#yearly-subscriptions-url').val();
    $.ajax({
        type: "GET",
        url: url += '?year=' + year,
        dataType: "json",
        success: function (res) {
            var labels = displayMonths('long');
            var subscriptions = [];
            var totalAmount = 0;

            for (var i = 0; i <= 11; i++) {
                // Match on the month number the API sends. The label is language
                // dependent, so matching by name would empty the chart the moment
                // the user reads months in the other language.
                var subscriptionsData = res.find(function (item) {
                    return typeof item.month_number !== 'undefined'
                        ? Number(item.month_number) === i + 1
                        : item.month === labels[i];
                });

                var amount = subscriptionsData ? subscriptionsData.total_amount : 0;
                subscriptions[i] = amount;
                totalAmount += Number(amount) || 0;
            }

            updateTotalAmountDisplay(totalAmount);

            subscriptionChart(subscriptions);
        },
    });
}



function updateTotalAmountDisplay(amount) {
    $('.green-circle + p strong').text(formatMoney(amount));
}

let statiSticsValu = null;

function subscriptionChart(subscriptions) {
    if (statiSticsValu) {
        statiSticsValu.destroy();
    }

    // Correcting month indexing issue
    let correctedSubscriptions = new Array(12).fill(0);
    subscriptions.forEach((value, index) => {
        if (index >= 0 && index < 12) {
            correctedSubscriptions[index] = value;
        }
    });

    var ctx = document.getElementById('monthly-statistics').getContext('2d');
    var gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0.2192, '#00987F');
    gradient.addColorStop(0.803, '#14B8A6');

    var totals = correctedSubscriptions.reduce((acc, val) => acc + val, 0);

    statiSticsValu = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: displayMonths('short'),
            datasets: [{
                backgroundColor: gradient,
                label: "Total Subscription Amount: " + formatMoney(totals),
                fill: true,
                borderWidth: 0,
                borderColor: "#C52127",
                data: correctedSubscriptions,
                barThickness: 15,
                borderRadius: 10,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            aspectRatio: 2,
            plugins: {
                legend: {
                    position: 'top',
                    display: false,
                    labels: {
                        usePointStyle: true,
                        padding: 30,
                        font: {
                            weight: 'bold',
                            size: window.innerWidth < 768 ? 12 : 14
                        }
                    }
                },
                tooltip: {
                    mode: "index",
                    intersect: false,
                    backgroundColor: "white",
                    titleColor: "black",
                    bodyColor: "black",
                    borderWidth: 2,
                    shadowOffsetX: 3,
                    shadowOffsetY: 3,
                    shadowBlur: 6,
                    shadowColor: "rgba(0, 0, 0, 0.2)"
                },
            },
            scales: {
                x: {
                    display: true,
                    grid: { display: false },
                    categoryPercentage: 0.5,
                    barPercentage: 0.5,
                    ticks: {
                        font: { size: window.innerWidth < 768 ? 10 : 12 }
                    }
                },
                y: {
                    display: true,
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatAxisTick(value);
                        },
                        font: { size: window.innerWidth < 768 ? 10 : 12 }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)',
                        lineWidth: 1,
                        drawBorder: false,
                        drawOnChartArea: true,
                        tickMarkLength: 5,
                        borderDash: [5, 5],
                    }
                }
            },
            layout: {
                padding: { left: 10, right: 10, top: 10, bottom: 10 }
            },
            onResize: function(chart, size) {
                chart.data.datasets[0].barThickness = size.width < 768 ? 10 : 15;
            }
        }
    });
}

// Financial Overview End Here


