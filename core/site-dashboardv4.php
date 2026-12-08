<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/common/auth.php';
require_once __DIR__ . '/common/csrf.php';

$site_id = intval($_GET['site'] ?? 0);
if (!$site_id) { header('Location: ' . ees_url_path('dashboard.php')); exit; }

try {
    $stmt = getDB('admin')->prepare("SELECT site_name, db_name FROM tbl_site WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $site_id]);
    $site_details = $stmt->fetch();
} catch (PDOException $e) {
    error_log("site-dashboardv4 PDO error: " . $e->getMessage());
    header('Location: ' . ees_url_path('dashboard.php')); exit;
}
if (!$site_details) { header('Location: ' . ees_url_path('dashboard.php')); exit; }

$site_name  = $site_details['site_name'];
$site_db    = $site_details['db_name'];
$show_fap_fault = preg_match('/^sainte_marie(\.php)?$/', (string)$site_db) === 1;
$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">

<head>
<title>Ecoasis - Positive Energies | ECOASIS</title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
<link rel="shortcut icon" type="image/x-icon" href="assets/images/logo_icon.png">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.3/themes/base/jquery-ui.min.css" integrity="sha512-8PjjnSP8Bw/WNPxF6wkklW6qlQJdWJc/3w/ZQPvZ/1bjVDkrrSqLe9mfPYrMxtnzsXFPc434+u4FHLnLjXTSsg==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.3/jquery-ui.min.js" integrity="sha512-Ww1y9OuQ2kehgVWSD/3nhgfrb424O3802QYP/A5gPXoM4+rRjiKrjHdGxQKrMGQykmsJ/86oGdHszfcVgUr4hA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<!--Font Awesome-->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">        

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<!--DataTables-->
<link rel="stylesheet" href="assets/css/dataTables.min.css">

<!-- MAIN CSS -->
<link rel="stylesheet" href="assets/css/custom.css">
<link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/ees-theme.css">

<!--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>-->

<!--chartJS -->
<!--<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>-->
<!--<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>-->
<!--<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>-->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" integrity="sha512-BNaRQnYJYiPSqHHDb58B0yaPfCu+Wgds8Gp/gU33kqBtgNS4tSPHuGibyoeqMV/TJlSKda6FXzoEyYGjTe+vXA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script> 

<style>

.bg-gray-100 {
    background-color: #f8f9fa !important;
}

.bg-on {
    background-color: #70AD47 !important;
}

.bg-alarm {
    background-color: #CA5952 !important;
}

.bg-fault {
    background-color: #e6a817 !important;
}

.fap-lamps {
    display: flex;
    justify-content: space-between;
    gap: 8px;
}

.fap-lamp {
    flex: 1;
    text-align: center;
}

.fap-lamp p {
    font-size: 12px;
    margin: 6px 0 0;
}

.bg-gray-500 {
    background-color: #adb5bd !important;
}

.br-25 {
    border-radius: 0.5rem;
}

.top_counter .icon i {
    font-size: 35px;
    color: #00bdaa;
}    

#grid_availability {
    font-family:'Nunito Sans', sans-serif;
    font-weight: bold;
}

.space:nth-child(3) {
    margin-left:auto;
}

.space:nth-child(1) {
    margin-right:auto;
}


.space:nth-child(3) {
    margin-right: 50px;
}

.space:nth-child(1) {
    margin-left: 50px;
}

#zoom_reset {
  margin-right: 32px;
  float: right;  
}

.fa-download {
    font-size: 18px; 
    float: right;
    cursor:pointer;
    margin-right: -134px;
    margin-top: 9px;    
}

@media (max-width: 820px) {
    .space:nth-child(3) {
        margin-right: 0px;
        margin-left: 0px;
        
    }
    .space:nth-child(1) {
        margin-left: 0px;
        margin-right: 0px;
    }    

}
</style>

</head>
<body data-theme="theme-cyan">

<!-- Page Loader -->
<?php include_once("common/page-loader.php") ?>


<!-- Overlay For Sidebars -->

<div id="wrapper">

    <!-- Header -->
    <?php include_once("common/header.php") ?>

    <!-- Left sidebar-->
    <?php include_once("common/sidebar.php") ?>
    
    <div id="content">
        <div id="main-content">
            <div class="container-fluid">
                <div class="block-header">
                    <div class="row g-3">
                        <div class="col-lg-6 col-md-8 col-sm-12">
                            <h2><?php echo htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'); ?></h2>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="dashboard"><i class="icon-home"></i></a></li>
                                <li class="breadcrumb-item"><a href="dashboard">Dashboard</a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'); ?></li>
                            </ul>
                        </div>            
                    </div>
                </div>           
                
                <!-- KPI Stat Cards -->
                <div class="row g-3 mb-3">
                    <div class="col-lg-9">
                        <div class="row g-3">
                            <div class="col-lg-4 col-md-6 col-sm-12">
                                <div class="ees-stat-card">
                                    <div class="ees-stat-icon green"><i class="fa fa-bolt"></i></div>
                                    <div>
                                        <div class="ees-stat-label">Today's Production</div>
                                        <div class="ees-stat-value" id="daily_prod">—</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6 col-sm-12">
                                <div class="ees-stat-card">
                                    <div class="ees-stat-icon blue"><i class="fa fa-calendar"></i></div>
                                    <div>
                                        <div class="ees-stat-label">Monthly Production</div>
                                        <div class="ees-stat-value" id="monthly_prod">—</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6 col-sm-12">
                                <div class="ees-stat-card">
                                    <div class="ees-stat-icon orange"><i class="fa fa-line-chart"></i></div>
                                    <div>
                                        <div class="ees-stat-label">Yearly Production</div>
                                        <div class="ees-stat-value" id="yearly_prod">—</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6 col-sm-12">
                                <div class="ees-stat-card">
                                    <div class="ees-stat-icon teal"><i class="fa fa-tachometer"></i></div>
                                    <div>
                                        <div class="ees-stat-label">Active Power</div>
                                        <div class="ees-stat-value" id="active_power">—</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6 col-sm-12">
                                <div class="ees-stat-card">
                                    <div class="ees-stat-icon orange"><i class="fa fa-sun-o"></i></div>
                                    <div>
                                        <div class="ees-stat-label">Avg Irradiance</div>
                                        <div class="ees-stat-value" id="avg_irradiance">—</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6 col-sm-12">
                                <div class="ees-stat-card">
                                    <div class="ees-stat-icon blue"><i class="fa fa-clock-o"></i></div>
                                    <div>
                                        <div class="ees-stat-label">Sun Hours</div>
                                        <div class="ees-stat-value" id="sun_hours">—</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <?php if ($show_fap_fault): ?>
                        <div class="d-flex flex-column gap-3 h-100">
                            <div class="card">
                                <div class="header">
                                    <h2>General Alarm</h2>
                                </div>
                                <div class="body">
                                    <div class="fap-lamps">
                                        <div class="fap-lamp">
                                            <button class="mb-1 rounded-circle b p-3 border-0 bg-gray-500" id="main_fap_normal"></button>
                                            <p class="text-dark">Normal</p>
                                        </div>
                                        <div class="fap-lamp">
                                            <button class="mb-1 rounded-circle b p-3 bg-gray-500 border-0" id="main_fap_alarm"></button>
                                            <p class="text-dark">General Alarm</p>
                                        </div>
                                    </div>
                                    <p class="text-muted mb-0 text-sm mt-2 text-center" id="fap_na_label">N/A</p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="header">
                                    <h2>Fire Alarm</h2>
                                </div>
                                <div class="body">
                                    <div class="fap-lamps">
                                        <div class="fap-lamp">
                                            <button class="mb-1 rounded-circle b p-3 border-0 bg-gray-500" id="main_fap_fire_normal"></button>
                                            <p class="text-dark">Normal</p>
                                        </div>
                                        <div class="fap-lamp">
                                            <button class="mb-1 rounded-circle b p-3 bg-gray-500 border-0" id="main_fap_fire"></button>
                                            <p class="text-dark">Fire Alarm</p>
                                        </div>
                                    </div>
                                    <p class="text-muted mb-0 text-sm mt-2 text-center" id="fap_fire_na_label">N/A</p>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card h-100">
                            <div class="header">
                                <h2>Fire Alarm Panel</h2>
                            </div>
                            <div class="body">
                                <div class="fap-lamps">
                                    <div class="fap-lamp">
                                        <button class="mb-1 rounded-circle b p-3 border-0 bg-gray-500" id="main_fap_normal"></button>
                                        <p class="text-dark">Normal</p>
                                    </div>
                                    <div class="fap-lamp">
                                        <button class="mb-1 rounded-circle b p-3 bg-gray-500 border-0" id="main_fap_alarm"></button>
                                        <p class="text-dark">General Alarm</p>
                                    </div>
                                </div>
                                <p class="text-muted mb-0 text-sm mt-2 text-center" id="fap_na_label">N/A</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row clearfix g-3 mb-3">
                    <div class="col-lg-12">
                        <div class="datepicker">
                            <label>Choose date:</label>
                            <button class="dateBtn" id="prevDate" type="button"><i class="fa fa-angle-left"></i></button>
                            <input type="date" id="calendar" onchange="render();" max="<?php echo date("Y-m-d"); ?>">                            
                            <button class="dateBtn" id="nextDate" type="button"><i class="fa fa-angle-right"></i></button>
                        </div>
                    </div>
                </div>
                            
                <div class="row clearfix g-3 mb-3">
                    <div class="col-lg-12">
                        <div class="card shadow-sm">
                            <div class="header">
                                <h2 style="display: inline-block;">Plant KPI<small>Production | Irradiance | Power</small> </h2> 
                                <button class="btn btn-primary" id="zoom_reset" onclick="resetZoomBtn(kpi)">Reset Zoom</button>
                                <i class="fa fa-download" onclick="downloadKPI()"  title="Download"></i>
                            </div>
        
                            <div class="body chartKPI">                        
                                <canvas id="kpi"></canvas>                        
                            </div>                    
                        </div>
                    </div>                     
                </div>
                
                <div class="row clearfix g-3 mb-3">
                    
                    <div class="col-lg-6 col-md-12 col-sm-12">
                        <div class="card shadow-sm">
                            <div class="header">
                                <h2 style="display: inline-block;">Production <small>Hourly Production</small> </h2> 
                            </div>	
                    		<div class="body" id="chart-con" style="height: 100%;">
        	                    <div class="chartBox" style="height: 499px;">
        	                        <canvas id="barChart"></canvas> 
        	                    </div> 
                            </div>
                        </div>
                    </div>
                        
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="header">
                                <h2 style="display: inline-block;">Weather<small>Irradiance | Ambient Temperature | Panel Temperature</small> </h2> 
                            </div>	
                    		<div class="body" id="chart-con" style="height: 100%;">
        	                    <div class="chartBox" style="height: 499px;">
        	                        <canvas id="lineChart"></canvas> 
        	                    </div> 
                            </div>
                        </div>
                        
                    </div>
                </div>

            <!-- Footer -->
            <?php include_once("common/footer.php") ?>
            
        </div>
    </div> 
</div>


<script>
    // document.getElementById("calendar").addEventListener("change", function() {
    //     let date = new Date(this.value);
    //     let formattedDate = date.toLocaleDateString("en-GB"); // "DD/MM/YYYY"
    //     console.log(formattedDate);
    // });
</script>

<!-- GET Site Data -->
<script>

var barchart_labels = [];
var barchart_data = [];
var line_labels = [];
var line_irradiance = [];
var line_ambtemp = [];
var line_pantemp = [];
var active_power = [];


var kpi_irradiance = [];
var kpi_prod = [];
var kpi_active_power = [];

function eesHasValue(val) {
    return val !== null && val !== undefined && val !== '' && !(typeof val === 'number' && isNaN(val));
}

function eesSetEnergy(id, val) {
    var el = document.getElementById(id);
    if (!el) return;
    if (!eesHasValue(val)) { el.textContent = 'N/A'; return; }
    val = Number(val);
    el.textContent = val < 1000 ? val.toFixed(2) + ' kWh' : (val / 1000).toFixed(2) + ' MWh';
}

function applyCardData(data) {
    if (!data || data.status === 'Err') {
        ['daily_prod','monthly_prod','yearly_prod','active_power','avg_irradiance','sun_hours'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = 'N/A';
        });
        return;
    }

    eesSetEnergy('daily_prod', data.daily_prod);
    eesSetEnergy('monthly_prod', data.monthly_prod);
    eesSetEnergy('yearly_prod', data.yearly_prod);

    var ap = document.getElementById('active_power');
    if (ap) {
        ap.textContent = eesHasValue(data.active_power) ? Number(data.active_power).toFixed(2) + ' kW' : 'N/A';
    }

    var irr = document.getElementById('avg_irradiance');
    if (irr) {
        irr.innerHTML = eesHasValue(data.avg_irr) ? Number(data.avg_irr).toFixed(2) + ' W/m<sup>2</sup>' : 'N/A';
    }

    var sun = document.getElementById('sun_hours');
    if (sun) {
        if (!eesHasValue(data.sun_hours)) {
            sun.textContent = 'N/A';
        } else {
            var mins = parseInt(data.sun_hours, 10);
            sun.textContent = Math.floor(mins / 60) + ' hours ' + (mins % 60) + ' minutes';
        }
    }
}

function loadCardData() {
    $.ajax({
        type: "POST",
        url: "scripts/get_site_card_data",
        data: {
            "site_db": '<?php echo $site_db;?>'
        },
        success: applyCardData,
        error: function () { applyCardData(null); }
    });
}

function updateFapStatus() {
    $.ajax({
        type: "POST",
        url: "scripts/get_site_fap_status",
        data: { site_db: '<?php echo $site_db; ?>' },
        success: function (data) {
            if (!data || data.status !== 'OK') return;

            var normalBtn = document.getElementById('main_fap_normal');
            var alarmBtn  = document.getElementById('main_fap_alarm');
            var fireNormalBtn = document.getElementById('main_fap_fire_normal');
            var fireBtn  = document.getElementById('main_fap_fire');
            var naLabel   = document.getElementById('fap_na_label');
            var fireNaLabel = document.getElementById('fap_fire_na_label');
            if (!normalBtn || !alarmBtn) return;

            var hasData = !!data.has_data;
            var alarm   = hasData && !!data.alarm_active;
            var fault   = hasData && !!data.fault_active;
            var general = fireBtn ? fault : alarm;
            var fire    = fireBtn ? alarm : false;

            function setLamp(btn, onClass, on) {
                if (!btn) return;
                btn.classList.toggle(onClass, on);
                btn.classList.toggle('bg-gray-500', !on);
            }

            setLamp(normalBtn, 'bg-on', hasData && !general);
            setLamp(alarmBtn, 'bg-alarm', general);
            setLamp(fireNormalBtn, 'bg-on', hasData && !fire);
            setLamp(fireBtn, 'bg-alarm', fire);
            if (naLabel) naLabel.style.display = hasData ? 'none' : '';
            if (fireNaLabel) fireNaLabel.style.display = hasData ? 'none' : '';
        }
    });
}




//Get Barchart Data
function get_barchart_data(date){
    
    $.ajax({
        type: "POST",
        url: "scripts/get_site_barchart",
        async: false,
        data: {
            "site_db": '<?php echo $site_db;?>',
            "date": date
        },
        success: function(dataResult) {
            var data = dataResult;
            if (!Array.isArray(data)) return;
            for(var i = 0; i < data.length; i++){
                
                kpi_prod.push({"x": data[i].time, "y": data[i].production});
                
                barchart_labels.push(data[i].time);
                barchart_data.push(data[i].production)
                
            }
            // console.log(kpi_prod);
        }
    });
    
    
}

//Get Line Chart Data
function get_linechart_data(date){
    
    $.ajax({
        type: "POST",
        url: "scripts/get_site_irradiance",
        async: false,
        data: {
            "site_db": '<?php echo $site_db;?>',
            "date": date
        },
        success: function(dataResult) {
            var data = dataResult;
            if (!Array.isArray(data)) return;
            for(var i = 0; i < data.length; i++){
                
                kpi_irradiance.push({"x": data[i].time, "y": data[i].irradiance});
                
                line_labels.push(data[i].time);
                line_irradiance.push(data[i].irradiance)
                line_ambtemp.push(data[i].ambient_temp);
                line_pantemp.push(data[i].panel_temp)
                
            }
            // console.log(kpi_irradiance);
        }
    });
    
}

function getActivePower(date){
    
    $.ajax({
        type: "POST",
        url: "scripts/get_site_active_power",
        async: false,
        data: {
            "site_db": '<?php echo $site_db;?>',
            "date": date
        },
        success: function(dataResult) {
            var data = dataResult;
            if (!Array.isArray(data)) return;
            for(var i = 0; i < data.length; i++){
                kpi_active_power.push({"x": data[i].time, "y": data[i].active_power});
                // active_power.push(data[i].active_power);
            }
        }
    });
}

// White background plugin
const white_back = {
  id: 'customCanvasBackgroundColor',
  beforeDraw: (chart, args, options) => {
    const {ctx} = chart;
    ctx.save();
    ctx.globalCompositeOperation = 'destination-over';
    ctx.fillStyle = options.color || 'white';
    ctx.fillRect(0, 0, chart.width, chart.height);
    ctx.restore();
  }
};

const eesNoData = {
  id: 'eesNoData',
  afterDraw: (chart) => {
    var has = chart.data.datasets.some(function (ds) { return ds.data && ds.data.length; });
    if (has) return;
    var ctx = chart.ctx;
    var area = chart.chartArea || {};
    var x = ((area.left || 0) + (area.right || chart.width)) / 2;
    var y = ((area.top || 0) + (area.bottom || chart.height)) / 2;
    ctx.save();
    ctx.fillStyle = '#888';
    ctx.font = '600 18px Nunito Sans, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('N/A', x, y);
    ctx.restore();
  }
};  


var kpi;

function renderKpiChart(){
    
    // console.log(barchart_data);
    
    const zoomOptions = {
      pan: {
        enabled: true,
        modifierKey: 'ctrl',
      },
      zoom: {
        drag: {
          enabled: true
        },
        mode: 'x',
      },
    };
    
    const dataKPI = {
      labels: line_labels,
      datasets: [
      {
        type: 'line',
        label: 'Active Power (kW)',
        yAxisID: 'A',
        data: kpi_active_power,
        fill: false,
        // backgroundColor: '#36648B',
        // borderColor: '#36648B',
        backgroundColor: '#5cb7f2',
        borderColor: '#5cb7f2',        
        tension: 0.4,
        pointRadius: 1,
        // pointHoverBackgroundColor: '#36648B',
        // pointBorderColor: 'transparent',
        // pointBackgroundColor: 'transparent',
      },
        {
        type: 'line',
        label: 'Irradiance (W/m2)',
        yAxisID: 'B',
        data: kpi_irradiance,
        // data: [{x:"08:45",y: 12},{x: "09:00",y: 19},{ x: "09:15",y: 7},{x: "09:30",y: 9},{x: "09:45",y: 10}],
        fill: false,
        backgroundColor: '#F2BB46',
        borderColor: '#F2BB46',
        title: 'Irradiance (W/2)',
        tension: 0.4,
        pointRadius: 1,
        // pointHoverBackgroundColor: '#F2BB46',
        // pointBorderColor: 'transparent',
        // pointBackgroundColor: 'transparent'
      },      
      {
        type: 'bar',
        label: 'Production (kWh)',
        yAxisID: 'C',
        data: kpi_prod,
        // data: [{x: "09:00",y: 3},{x: "10:00",y: 5},{x: "11:00",y: 3}],
        backgroundColor: '#CA5952',
        borderColor: '#CA5952',
        maxBarThickness: 35
      }
      ]
    };
    
    const configKPI = {
      data: dataKPI,
      options: {
        enabled: true,
        scales: {       
            A: {
                type: 'linear',
                position: 'left',
                title: {
                    display: true,
                    text: 'Active Power (kW)',
                    font: {
                        size: 17,
                        weight: 'bold'
                    }                
                },
                grid:{
                    display:false
                }            
            },
            B: {
                type: 'linear',
                position: 'right',
                title: {
                    display: true,
                    text: 'Irradiance (W/m2)',
                    font: {
                        size: 17,
                        weight: 'bold'
                    }                
                },
                grid:{
                    display:false
                }
            },
            C: {
                type: 'linear',
                position: 'left',
                title: {
                    display: true,
                    text: 'Production (kWh)',
                    font: {
                        size: 17,
                        weight: 'bold'
                    }
                }            
            },        
            x: {
              title: {
                display: true,
                text: 'Time',
                font: {
                    size: 13,
                    weight:'bold'
                }            
              },
                // type: 'time',
                // time: {
                //   unit: 'second'
                // }              
              type: 'time',
              time: {
                parser: 'HH:mm:ss',
                unit: 'hour',
                tooltipFormat: 'HH:mm',
                displayFormats: {
                  hour: 'HH:mm'
                }                
            },              
            }
        },
        plugins: {
            zoom: zoomOptions,
            legend: {
                position: 'bottom',
                display: true,
            },
            tooltip: {
                enabled: true,
            }
        },
        maintainAspectRatio:false,
        responsive: true,
        // interaction: {
        //     mode: 'index'
        // },
      },
      plugins: [white_back, eesNoData],
    };
    
    let chartStatus = Chart.getChart("kpi"); // <canvas> id
    if (chartStatus != undefined) {
      chartStatus.destroy();
    }
    
    // render init block
    kpi = new Chart(
      document.getElementById('kpi'),
      configKPI
    );
    
}

function resetZoomBtn(){
    kpi.resetZoom();
}

function renderBarchart(){
    
    const dataBar = {
      labels: barchart_labels,
      datasets: [{
        label: 'Production (KWh)',
        data: barchart_data,
        backgroundColor: [
          '#CA5952'
        ],
        borderColor: [
          '#CA5952'
        ]                                    
      }]
    };
    
    // config 
    const configBar = {
      type: 'bar',
      maxBarThickness: 30,
      data: dataBar,
      options: {
    	scales: {
    	  x: {
    	    grid: {
    	      display: false
    	    },
            title: {
                display: true,
                text: 'Time',
                font: {
                    size: 13,
                    weight: 'bold'
                }
            },
            ticks:{
                autoSkip: false
            }
    	  },
    	  y: {
    	    grid: {
    	      display: false
    	    },
            title: {
                display: true,
                text: 'Production(kWh)',
                font: {
                    size: 13,
                    weight: 'bold'
                }
            }                                	    
    	  }
    	},
        maintainAspectRatio:false,
        responsive: true
      },
      plugins: [white_back, eesNoData],
    };
    
    let chartStatus = Chart.getChart("barChart"); // <canvas> id
    if (chartStatus != undefined) {
      chartStatus.destroy();
    }
    
    // render init block
    const barChart = new Chart(
      document.getElementById('barChart'),
      configBar
    );
    
}

function renderLineChart(){
    
    // setup Line Chart
    const dataLine = {
      labels: line_labels,
      datasets: [{
        type: 'line',
        label: 'Irradiance (W/m2)',
        yAxisID: 'A',
        fill: false,
        data: line_irradiance,
        backgroundColor: "#F2BB46",
        borderColor: "#F2BB46",
        title: 'Irradiance (W/2)',
        tension: 0.4,
        pointRadius: 1,
      },
      {
        type: 'line',
        label: 'Ambient Temperature (°C)',
        yAxisID: 'B',
        fill: false,
        data: line_ambtemp,
        backgroundColor: "RGB(154,181,255)",
        borderColor: "RGB(154,181,255)",
        title: 'Ambient Temperature (°C)',
        tension: 0.4,
        pointRadius: 1,
      },
      {
        type: 'line',
        label: 'Panel Temperature (°C)',
        yAxisID: 'B',
        fill: false,
        data: line_pantemp,
        backgroundColor: "#ff7a00",
        borderColor: "#ff7a00",
        title: 'Panel Temperature (°C)',
        tension: 0.4,
        pointRadius: 1,
      }
    ]
    };
    
   
    
    // config 
    const configLine = {
      type: 'line',
      data: dataLine,
      options: {
        enabled: true,
        scales: {       
            A: {
                type: 'linear',
                position: 'left',
                title: {
                    display: true,
                    text: 'Irradiance (kWh/m2)',
                    font: {
                        size: 13,
                        weight: 'bold'
                    }
                },
        	    grid: {
        	      display: false
        	    }            
            },
            B: {
                type: 'linear',
                position: 'right',
                title: {
                    display: true,
                    text: 'Temperature (°C)',
                    font: {
                        size: 13,
                        weight: 'bold'
                    }                
                },
        	    grid: {
        	      display: false
        	    }            
            },
            // C: {
            //     type: 'linear',
            //     position: 'right',
            //     title: {
            //         display: true,
            //         text: 'Test',
            //         font: {
            //             size: 13,
            //             weight: 'bold'
            //         }
            //     },
        	   // grid: {
        	   //   display: false
        	   // },            
            // },
            x: {
              title: {
                display: true,
                text: 'Time',
                font: {
                    size: 13,
                    weight: 'bold'
                }
                },
                type: 'time',
                  time: {
                    parser: 'HH:mm:ss',
                    unit: 'hour',
                    tooltipFormat: 'HH:mm',
                    displayFormats: {
                      hour: 'HH:mm'
                    }                
                }
              },
            },
        maintainAspectRatio:false,
        responsive: true,
        interaction: {
            mode: 'index'
        },
      },
      plugins: [white_back, eesNoData],
    };
    
    let chartStatus = Chart.getChart("lineChart"); // <canvas> id
    if (chartStatus != undefined) {
      chartStatus.destroy();
    }
    // render init block
    const lineChart = new Chart(
      document.getElementById('lineChart'),
      configLine
    );
}

var date = new Date();
var currentDate = date.toISOString().substring(0,10);
// console.log(currentDate);
document.getElementById('calendar').value = currentDate;

const prevDate = document.getElementById("prevDate");
const nextDate = document.getElementById("nextDate");

prevDate.addEventListener('click', () => { // add a click event listener
    
    let val = new Date(document.getElementById('calendar').value);
    val.setDate(val.getDate() - 1);
    let calendar_date = val.toISOString().substring(0,10);
    document.getElementById('calendar').value = calendar_date;
    
    render();
    
});

nextDate.addEventListener('click', () => { // add a click event listener
    
    let val = new Date(document.getElementById('calendar').value);
    val.setDate(val.getDate() + 1);
    let calendar_date = val.toISOString().substring(0,10);
    if(calendar_date <= currentDate){
        document.getElementById('calendar').value = calendar_date;
        render();
    }
});

// Full-page overlay loader shown while a new date is loading/rendering.
function eesDashLoader(show) {
    var id = 'ees-dash-loader';
    var el = document.getElementById(id);
    if (show) {
        if (!el) {
            el = document.createElement('div');
            el.id = id;
            el.style.cssText = 'position:fixed;inset:0;z-index:99998;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.55);';
            el.innerHTML = '<div style="background:#fff;padding:18px 24px;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.18);display:flex;align-items:center;gap:12px;">' +
                '<i class="fa fa-spinner fa-spin" style="font-size:22px;color:#70ad47;"></i>' +
                '<span style="font-weight:600;color:#444;">Loading\u2026</span></div>';
            document.body.appendChild(el);
        }
        el.style.display = 'flex';
    } else if (el) {
        el.style.display = 'none';
    }
}

function render(){
    
    // The data fetches below are synchronous (async:false), so they block the UI
    // thread. Show the loader first, then defer the work one tick so the browser
    // can actually paint the overlay before the thread is blocked.
    eesDashLoader(true);
    
    setTimeout(function() {
        try {
            let val = new Date(document.getElementById('calendar').value);
            let db_date = val.toISOString().split('T')[0];
            
            
            barchart_labels = [];
            barchart_data = [];
            line_labels = [];
            line_irradiance = [];
            line_ambtemp = [];
            line_pantemp = [];
            active_power = [];
            
            kpi_irradiance = [];
            kpi_prod = [];
            kpi_active_power = [];
            
            get_barchart_data(db_date);
            get_linechart_data(db_date);
            getActivePower(db_date);
            
            renderKpiChart();
            renderBarchart();
            renderLineChart();
        } finally {
            eesDashLoader(false);
        }
    }, 50);
    
}


function refreshLiveData() {
    loadCardData();
    updateFapStatus();

    var cal = document.getElementById('calendar');
    if (!cal || cal.value !== currentDate) return;

    barchart_labels = [];
    barchart_data = [];
    line_labels = [];
    line_irradiance = [];
    line_ambtemp = [];
    line_pantemp = [];
    active_power = [];
    kpi_irradiance = [];
    kpi_prod = [];
    kpi_active_power = [];

    get_barchart_data(cal.value);
    get_linechart_data(cal.value);
    getActivePower(cal.value);
    renderKpiChart();
    renderBarchart();
    renderLineChart();
}

$(document).ready(function() {
    
    var val = new Date(document.getElementById('calendar').value);
    let date = val.toISOString().split('T')[0];
    
    loadCardData();
    updateFapStatus();
    get_barchart_data(date);
    get_linechart_data(date);
    getActivePower(date);
    renderKpiChart();
    renderBarchart();
    renderLineChart();

    setInterval(refreshLiveData, 60000);
    
});





//New

// const kpi = {
//   labels: ["01:00","02:00","03:00","04:00","05:00","06:00","07:00"],
//   datasets: [{
//     type: 'line',
//     label: 'Irradiance (kWh/m2)',
//     yAxisID: 'A',
//     data: ["1","2","3","4","5","6","7"],
//     fill: false,
//     backgroundColor: '#F2BB46',
//     borderColor: '#F2BB46',
//     title: 'Irradiance (kWh/2)',
//     tension: 0.4,
//     pointRadius: 0       
//   },
//   {
//     type: 'line',
//     label: 'PR (%)',
//     yAxisID: 'B',
//     data: ["1","2","3","4","5","6","7"],
//     fill: false,
//     backgroundColor: '#7CAF57',
//     borderColor: '#7CAF57',
//     tension: 0.4,
//     pointRadius: 0
//   },
//     {
//     type: 'bar',
//     label: 'Production (kWh)',
//     yAxisID: 'C',
//     data: ["1","2","3","4","5","6","7"],
//     backgroundColor: '#CA5952'
//   }  ]
// };

// const plugin = {
//   id: 'customCanvasBackgroundColor',
//   beforeDraw: (chart, args, options) => {
//     const {ctx} = chart;
//     ctx.save();
//     ctx.globalCompositeOperation = 'destination-over';
//     ctx.fillStyle = options.color || 'white';
//     ctx.fillRect(0, 0, chart.width, chart.height);
//     ctx.restore();
//   }
// };
// // config 

// const configKPI = {
//   data: kpi,
//   options: {
//     enabled: true,
//     scales: {       
//         A: {
//             type: 'linear',
//             position: 'right',
//             title: {
//                 display: true,
//                 text: 'Irradiance (kWh/m2)',
//                 font: {
//                     size: 17,
//                     weight: 'bold'
//                 }
//             }            
//         },
//         B: {
//             type: 'linear',
//             position: 'right',
//             title: {
//                 display: true,
//                 text: 'PR (%)',
//                 font: {
//                     size: 17,
//                     weight: 'bold'
//                 }                
//             }            
//         },
//         C: {
//             type: 'linear',
//             position: 'left',
//             title: {
//                 display: true,
//                 text: 'Production (kWh)',
//                 font: {
//                     size: 17,
//                     weight: 'bold'
//                 }
//             }            
//         },
//         x: {
//           title: {
//             display: true,
//             text: 'Day',
//             font: {
//                 size: 17,
//             }            
//           }        
//         }
//     },
//     plugins: {
//         legend: {
//             position: 'bottom',
//             display: true,
//         }
//     },
//     maintainAspectRatio:false,
//     responsive: true,
//     interaction: {
//         mode: 'index'
//     },
//   },
//   plugins: [plugin],
// };


// // render init block
// const kpi = new Chart(
//   document.getElementById('kpi'),
//   configKPI
// );
    
</script>

<!--Download charts-->
<script>
function downloadKPI() {
    const imageLink = document.createElement('a');
    const canvas = document.getElementById('kpi');
    imageLink.download = 'kpi.png';
    imageLink.href = canvas.toDataURL('image/png', 1);
    imageLink.click();
}   

function downloadBar() {
    const imageLink = document.createElement('a');
    const canvas = document.getElementById('barChart');
    imageLink.download = 'total-production.png';
    imageLink.href = canvas.toDataURL('image/png', 1);
    imageLink.click();
}

function downloadWeather() {
    const imageLink = document.createElement('a');
    const canvas = document.getElementById('lineChart');
    imageLink.download = 'weather.png';
    imageLink.href = canvas.toDataURL('image/png', 1);
    imageLink.click();
}
</script>


<!-- Javascript -->
<script src="assets/bundles/libscripts.bundle.js"></script>    
<script src="assets/bundles/vendorscripts.bundle.js"></script>

<script src="assets/bundles/knob.bundle.js"></script>

<script src="assets/bundles/mainscripts.bundle.js"></script>
<script src="assets/js/index.js"></script>

<script src="assets/js/pages/tables/jquery-datatable.js"></script>
<script src="assets/bundles/datatablescripts.bundle.js"></script>
<script src="assets/js/widgets/infobox/infobox-1.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

</body>
</html>
