function servicePercentPie(seriesData){
    Highcharts.chart('servicePercentPie', {
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45
            },
            
        },
        tooltip: {
                headerFormat: '',
                pointFormat: '<b> {point.name}</b><br/>' +
                    'Percentage: <b>{point.y} %</b><br/>',
        },
        title: {
            text: 'Request Percentage By Service',
            align: 'left'
        },
        plotOptions: {
            pie: {
                innerSize: 100,
                depth: 45
            },
            series: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: [{
                    enabled: true,
                    distance: 20
                }, {
                    enabled: true,
                    distance: 15,
                    x: 0,
                    y: 20,
                    format: '{point.y}%',
                    style: {
                        fontSize: '1em',
                        textOutline: 'none',
                        opacity: 0.7
                    },
                }]
            }
        },
        series: [{
            name: 'Services',
            data: seriesData,
        }],
    });
}
function serviceCountPie(seriesData){
    Highcharts.chart('serviceCountPie', {
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45
            }
        },
        tooltip: {
                headerFormat: '',
                pointFormat: '<b> {point.name}</b><br/>' +
                    'Hit Count: <b>{point.y}</b><br/>',
        },
        title: {
            text: 'Request Hit Count By Service',
            align: 'left'
        },
        plotOptions: {
            pie: {
                innerSize: 100,
                depth: 45
            },
            series: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: [{
                    enabled: true,
                    distance: 20
                }, {
                    enabled: true,
                    distance: 15,
                    x: 0,
                    y: 20,
                    format: '{point.y}',
                    style: {
                        fontSize: '1em',
                        textOutline: 'none',
                        opacity: 0.7
                    },
                }]
            }
        },
        series: [{
            name: 'Services',
            data: seriesData,
        }]
    });
}
function serviceChartPercentPie(seriesData){
    Highcharts.chart('servicePercentPie', {
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'Request Percentage By Service',
            align: 'left'
        },
        accessibility: {
            point: {
                valueSuffix: '%'
            }
        },
        tooltip: {
            headerFormat: '',
            pointFormat: '<b> {point.name}</b><br/>' +
                'Percentage: <b>{point.y} %</b><br/>'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 35,
                dataLabels: {
                    enabled: true,
                    format: '{point.name}'
                }
            },
            series: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: [{
                    enabled: true,
                    distance: 20
                }, {
                    enabled: true,
                    distance: 15,
                    x: 0,
                                y: 20,
                    format: '{point.y}%',
                    style: {
                        fontSize: '1em',
                        textOutline: 'none',
                        opacity: 0.7
                    },
                }]
            }
        },
        series: [{
            name: ['Services'],
            data: seriesData,
        }]
    });
}
function serviceChartCountPie(seriesData){
    Highcharts.chart('serviceCountPie', {
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'Request Hit Count By Service',
            align: 'left'
        },
        accessibility: {
            point: {
                valueSuffix: '%'
            }
        },
        tooltip: {
            headerFormat: '',
            pointFormat: '<b> {point.name}</b><br/>' +
                'Hit Count: <b>{point.y} </b><br/>'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 35,
                dataLabels: {
                    enabled: true,
                    format: '{point.name}'
                }
            },
            series: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: [{
                    enabled: true,
                    distance: 20
                }, {
                    enabled: true,
                    distance: 15,
                    x: 0,
                                y: 20,
                    format: '{point.y}',
                    style: {
                        fontSize: '1em',
                        textOutline: 'none',
                        opacity: 0.7
                    },
                }]
            }
        },
        series: [{
            name: ['Services'],
            data: seriesData,
        }]
    });
}
function servicePercentChartColumn(category,seriesData){
    console.log(seriesData);
    Highcharts.chart('servicePercentPie', {
        chart: {
            type: 'column',
            options3d: {
                enabled: true,
                alpha: 15,
                beta: 15,
                depth: 50,
                viewDistance: 25
            }
        },
        xAxis: {
            categories: category,
        },
        yAxis: {
            title: {
                enabled: false
            }
        },
        tooltip: {
                headerFormat: '<b>{point.key}</b><br>',
                pointFormat: 'Percentage: {point.y}%',
        },
        title: {
            text: 'Request Percentage By Service',
            align: 'left'
        },
        legend: {
            enabled: false
        },
        plotOptions: {
            column: {
                depth: 25,
                dataLabels: {
                    enabled: true,
                    format: '{point.y}%'
                }
            }
        },
        series: [{
            data: seriesData,
            colorByPoint: true
        }]
    });
}
function serviceCountChartColumn(category,seriesData){
    Highcharts.chart('serviceCountPie', {
        chart: {
            type: 'column',
            options3d: {
                enabled: true,
                alpha: 15,
                beta: 15,
                depth: 50,
                viewDistance: 25
            }
        },
        xAxis: {
            categories: category
        },
        yAxis: {
            title: {
                enabled: false
            }
        },
        tooltip: {
                headerFormat: '<b>{point.key}</b><br>',
                pointFormat: 'Hit Count: {point.y}',
        },
        title: {
            text: 'Request Hit Count By Service',
            align: 'left'
        },
        legend: {
            enabled: false
        },
        plotOptions: {
            column: {
                depth: 25,
                dataLabels: {
                    enabled: true,
                    format: '{point.y}'
                }
            }
        },
        series: [{
            data: seriesData,
            colorByPoint: true
        }]
    });
}
function loadServiceTbl(jsonData){
    var dataTable = $('#service-table').DataTable();
    dataTable.destroy();
    $("#service-table").DataTable({
        
        data: jsonData,
        columns: [
            { data:"id",
                render:function(e,t,a,r){
                    return r.row+1
                } 
            },
            { data: 'service', render: function (data, type, row) {
                return '<a style="color: #09549d;" onclick="loadDateWiseChart(\''+ data + '\')">' + data + '</a>'
            }},
            { data: 'percent' },
            { data: 'hitCount' }
        ]
    });
    
}
var responseData;
function loadDateWiseChart(service){
    if(service){
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        $.ajax({
            url: 'individualService',
            method: 'POST',
            data: {
                service: service,
            },
            headers:{
                "Content-Type":"application/x-www-form-urlencoded",
                'X-CSRF-TOKEN': csrfToken,
            },
            dataType:"json",
            success: function(response) {
            // console.log(response);
                if(response.status_code == 200){
                    if(response.chart_type == "stack_column_chart"){
                        $('.serviceChart').addClass('d-none');
                        $('.indServiceChart').removeClass('d-none');
                        $('.service-table-div').addClass('d-none');
                        $('.indiServiceTbldiv').removeClass('d-none');
                        indServiceStackColumnChart(response.stackCat,response.stackData);
                        loadIndiServiceTbl(response.indiServiceData);
                        responseData = response;
                    }else{
                        
                    }
                }
            },
            error: function(error) {
                console.error('Error deleting item:', error);
            },
        });
    }
}
function loadIndiServiceTbl(jsonData){
    var dataTable = $('#indService-table').DataTable();
    dataTable.destroy();
    $("#indService-table").DataTable({
        
        data: jsonData,
        columns: [
            { data:"id",
                render:function(e,t,a,r){
                    return r.row+1
                } 
            },
            { data: 'date'},
            { data: 'match' },
            { data: 'no_match' },
            { data: 'failed' }
        ]
    });
    
}
function indServiceStackColumnChart(category,seriesData){
    Highcharts.chart('individualServiceChart', {
        chart: {
            type: 'column',
            options3d: {
                enabled: true,
                alpha: 15,
                beta: 15,
                viewDistance: 25,
                depth: 40
            }
        },
        tooltip: {
                headerFormat: '<b>{point.key}</b><br>',
                // pointFormat: '<b> {point.name}</b><br/>' + 'Percentage: <b>{point.y} %</b><br/>',
                pointFormat: '<span style="color:{series.color}">\u25CF</span> {series.name}: {point.y} / {point.stackTotal}',
        },
        title: {
            text: 'Count By Individual Service',
            align: 'left'
        },
        xAxis: {
            categories:category
        },
        yAxis: {
            title: {
                enabled: false
            }
        },
        plotOptions: {
            column: {
                stacking: 'normal',
                depth: 40,
                
            },
            series: {
                dataLabels: {
                    enabled: true,
                    format: '{point.y}'
                }
            }
        },
        series: seriesData
    });
}
function indServiceLineChart(category,seriesData){
    Highcharts.chart('individualServiceChart', {
        chart: {
            type: 'spline',
        },
        title: {
            text: 'Count By Individual Service',
            align: 'left'
        },
        tooltip: {
                headerFormat: '<b>{point.key}</b><br>',
                pointFormat: '<span style="color:{series.color}">\u25CF</span> {series.name}: {point.y}',
        },
        
        xAxis: {
            categories:category
        },
        yAxis: {
            title: {
                enabled: false
            }
        },
        plotOptions: {
            spline: {
                dataLabels: {
                    enabled: true
                },
                enableMouseTracking: true
            }
        },
        series: seriesData
    });
}
function indServiceStackBarChart(category,seriesData){
    Highcharts.chart('individualServiceChart', {
        chart: {
            type: 'bar',
        },
        title: {
            text: 'Count By Individual Service',
            align: 'left'
        },
        tooltip: {
                headerFormat: '<b>{point.key}</b><br>',
                pointFormat: '<span style="color:{series.color}">\u25CF</span> {series.name}: {point.y}',
        },
        
        xAxis: {
            categories:category
        },
        yAxis: {
            title: {
                enabled: false
            }
        },
        legend: {
            reversed: true
        },
        plotOptions: {
            series: {
                stacking: 'normal',
                dataLabels: {
                    enabled: true
                }
            }
        },
        series: seriesData
    });
}
function datewiseChartOption(){
    console.log(responseData); 
    var selectElement = document.getElementById("datewise_chart_opt");
    var chart_opt = selectElement.value;
    if(chart_opt == "line_chart"){
        indServiceLineChart(responseData.stackCat,responseData.stackData);
    }else if(chart_opt == "column_chart"){
        indServiceStackColumnChart(responseData.stackCat,responseData.stackData);
    }else if(chart_opt == "bar_chart"){
        indServiceStackBarChart(responseData.stackCat,responseData.stackData);
    }
}