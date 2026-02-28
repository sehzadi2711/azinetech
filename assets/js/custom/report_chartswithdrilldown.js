
// default on page load chart call
function loadReport(){
    $.ajax({
        url: 'reportChart',
        method: 'POST',
        data:$("#report-form").serialize(),
        headers:{
            "Content-Type":"application/x-www-form-urlencoded"
        },
        dataType:"json",
        success: function(response) {
        // console.log(response);
            if(response.status_code == 200){
                if(response.chart_type == "pie_chart"){
                    servicePercentPie();
                    serviceCountPie();
                    loadServiceTbl();
                }else{
                    serviceChartBar();
                    loadServiceTbl();
                }
            }
        },
        error: function(error) {
            console.error('Error deleting item:', error);
        },
    });
}

// 3D donut Percentage chart on page load without filter
function servicePercentPie(){
    Highcharts.chart('servicePercentPie', {
        chart: {
            type: 'column',
            options3d: {
                enabled: true,
                alpha: 45,
            },
            
            events: {
                drilldown: function(e) {
                    if (!e.seriesOptions) {
                        // For Match DrillDown
                        var drilldowns = {
                            'KYC': {
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 10],
                                    ['14-12-2023', 5],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ],
                            },
                            'KYB': {
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 25],
                                    ['14-12-2023', 15],
                                    ['15-12-2023', 5],
                                    ['16-12-2023', 21],
                                    ['17-12-2023', 21],
                                ]
                            },
                            'AML': {
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 20],
                                    ['14-12-2023', 16],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ]
                            },
                            'SCAN': {
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 24],
                                    ['14-12-2023', 14],
                                    ['15-12-2023', 23],
                                    ['16-12-2023', 12],
                                    ['17-12-2023', 26],
                                ]
                            },
                            'SOCIAL': {
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 12],
                                    ['14-12-2023', 24],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 8],
                                    ['17-12-2023', 10],
                                ]
                            },
                            'TRUST': {
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 14],
                                    ['14-12-2023', 3],
                                    ['15-12-2023', 15],
                                    ['16-12-2023', 13],
                                    ['17-12-2023', 21],
                                ]
                            },
                        },
                        // For No Match DrillDown
                        drilldowns2 = {
                            'KYC': {
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 13],
                                    ['14-12-2023', 15],
                                    ['15-12-2023', 15],
                                    ['16-12-2023', 24],
                                    ['17-12-2023', 23],
                                ]
                            },
                            'KYB': {
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 5],
                                    ['14-12-2023', 6],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 4],
                                    ['17-12-2023', 3],
                                ]
                            },
                            'AML': {
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 6],
                                    ['14-12-2023', 10],
                                    ['15-12-2023', 10],
                                    ['16-12-2023', 13],
                                    ['17-12-2023', 6],
                                ]
                            },
                            'SCAN': {
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 4],
                                    ['14-12-2023', 12],
                                    ['15-12-2023', 15],
                                    ['16-12-2023', 17],
                                    ['17-12-2023', 7],
                                ]
                            },
                            'SOCIAL': {
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 14],
                                    ['14-12-2023', 16],
                                    ['15-12-2023', 5],
                                    ['16-12-2023', 27],
                                    ['17-12-2023', 25],
                                ]
                            },
                            'TRUST': {
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 13],
                                    ['14-12-2023', 24],
                                    ['15-12-2023', 6],
                                    ['16-12-2023', 18],
                                    ['17-12-2023', 26],
                                ]
                            },
                        },
                        // For Failed DrillDown
                        drilldowns3 = {
                            'KYC': {
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 13],
                                    ['14-12-2023', 15],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9]
                                ]
                            },
                            'KYB': {
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 24],
                                    ['14-12-2023', 5],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ]
                            },
                            'AML': {
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 18],
                                    ['14-12-2023', 4],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ]
                            },
                            'SCAN': {
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 23],
                                    ['14-12-2023', 12],
                                    ['15-12-2023', 24],
                                    ['16-12-2023', 16],
                                    ['17-12-2023', 8],
                                ]
                            },
                            'SOCIAL': {
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 16],
                                    ['14-12-2023', 7],
                                    ['15-12-2023', 26],
                                    ['16-12-2023', 27],
                                    ['17-12-2023', 10],
                                ]
                            },
                            'TRUST': {
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 17],
                                    ['14-12-2023', 5],
                                    ['15-12-2023', 21],
                                    ['16-12-2023', 26],
                                    ['17-12-2023', 19],
                                ]
                            }
                        };
                        this.addSingleSeriesAsDrilldown(e.point, drilldowns[e.point.name]);
                        this.addSingleSeriesAsDrilldown(e.point, drilldowns2[e.point.name]);
                        this.addSingleSeriesAsDrilldown(e.point, drilldowns3[e.point.name]);
                        this.applyDrilldown();
                    }
                }
            }
        },
        // tooltip: {
        //     headerFormat: '',
        //     pointFormat: '<b> {point.name}</b><br/>' +
        //         'Percentage: <b>{point.y} %</b><br/>',
        // },
        title: {
            text: 'Request Percentage By Service',
            align: 'left'
        },
        xAxis: {
            type: 'category'
        },
        yAxis: {
            title:{
                enabled: false,
            }
        },
        plotOptions: {
            column: {
                allowPointSelect: true,
                stacking: 'normal',
                cursor: 'pointer',
                depth: 40,
                dataLabels: {
                    enabled: true,
                    distance: 20,
                    x: 0,
                    y: 20,
                    format: '{point.y}%',
                    style: {
                        fontSize: '1em',
                        textOutline: 'none',
                        opacity: 0.7
                    },
                },
            },
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 45,
                innerSize: 100,
                dataLabels: {
                    enabled: true,
                    distance: 20,
                    x: 0,
                    y: 20,
                    format: '{point.name}<br /> {point.y}%',
                    style: {
                        fontSize: '1em',
                        textOutline: 'none',
                        opacity: 0.7
                    },
                },
            }
        },
        legend: {
            enabled: false,
        },
        series: [{
            type: 'pie',
            name: 'Services',
            color: '#E04A49',
            data: [{
                    name: 'KYC',
                    y: 45,
                    color: '#2caffe',
                    drilldown: true
                }, {
                    name: 'KYB',
                    color: '#544fc5',
                    y: 70,
                    drilldown: true
                },
                {
                    name: 'AML',
                    color: '#00e272',
                    y: 65,
                    drilldown: true
                },
                {
                    name: 'SCAN',
                    color: '#fe6a35',
                    y: 58,
                    drilldown: true
                },
                {
                    name: 'SOCIAL',
                    color: '#6b8abc',
                    y: 63,
                    drilldown: true
                },
                {
                    name: 'TRUST',
                    color: '#d568fb',
                    y: 40,
                    drilldown: true
                }
            ]
        }],
        drilldown: {
            breadcrumbs: {
                position: {
                    align: 'right'
                }
            },
            series: [],
        }
        // chart: {
        //     type: 'pie',
        //     options3d: {
        //         enabled: true,
        //         alpha: 45
        //     }
        // },
        // tooltip: {
        //         headerFormat: '',
        //         pointFormat: '<b> {point.name}</b><br/>' +
        //             'Percentage: <b>{point.y} %</b><br/>',
        // },
        // title: {
        //     text: 'Request Percentage By Service',
        //     align: 'left'
        // },
        // xAxis: {
        //     type: 'category'
        // },
        // plotOptions: {
        //     pie: {
        //         innerSize: 100,
        //         depth: 45
        //     },
        //     series: {
        //         allowPointSelect: true,
        //         cursor: 'pointer',
        //         dataLabels: [{
        //             enabled: true,
        //             distance: 20
        //         }, {
        //             enabled: true,
        //             distance: 15,
        //             x: 0,
        //             y: 20,
        //             format: '{point.y}%',
        //             style: {
        //                 fontSize: '1em',
        //                 textOutline: 'none',
        //                 opacity: 0.7
        //             },
        //         }]
        //     }
        // },
        // series: [{
        //     name: 'Services',
        //     colorByPoint: true,
        //     data: [{
        //             name: 'KYC',
        //             y: 45,
        //             drilldown: 'kyc'
        //         }, {
        //             name: 'KYB',
        //             drilldown: 'kyb',
        //             y: 70
        //         }, {
        //             name: 'AML',
        //             drilldown: 'aml',
        //             y: 65
        //         }, {
        //             name: 'SCAN',
        //             drilldown: 'scan',
        //             y: 58
        //         }, {
        //             name: 'SOCIAL',
        //             drilldown: 'social',
        //             y: 63
        //         }, {
        //             name: 'TRUST',
        //             drilldown: 'trust',
        //             y: 40
        //     }]
        // }],
        // drilldown: {
        //     series: [{
        //         id: 'kyc',
        //         type: 'column',
        //         data: [['13-12-2023', 20],
        //             ['14-12-2023', 15],
        //             ['15-12-2023', 30]
        //         ],
        //     }],
        //     breadcrumbs: {
        //         position: {
        //             align: 'right'
        //         }
        //     },
        // }
    });
}

// 3D donut Hits COunt chart on page load without filter
function serviceCountPie(){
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
            data: [{
                    name: 'KYC',
                    y: 5412
                }, {
                    name: 'KYB',
                    y: 5869
                }, {
                    name: 'AML',
                    y: 7454,
                   
                }, {
                    name: 'SCAN',
                    y: 3548
                }, {
                    name: 'SOCIAL',
                    y: 7458
                }, {
                    name: 'TRUST',
                    y: 5141
            }],
        }]
    });
}

// 3D Pie Percentage Chart with All services Filter 
function serviceChartPercentPie(){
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
            data: 
            [{
                name: 'KYC',
                y: 45
            }, {
                name: 'KYB',
                y: 70
            }, {
                name: 'AML',
                y: 65
            }, {
                name: 'SCAN',
                y: 87
            }, {
                name: 'SOCIAL',
                y: 68
            }, {
                name: 'TRUST',
                y: 40
            }],
        }]
    });
}

// 3D Pie Hits Count Chart with All services Filter 
function serviceChartCountPie(){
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
            data: [{
                    name: 'KYC',
                    y: 5412
                }, {
                    name: 'KYB',
                    y: 5869
                }, {
                    name: 'AML',
                    y: 7454,
                   
                }, {
                    name: 'SCAN',
                    y: 3548
                }, {
                    name: 'SOCIAL',
                    y: 7458
                }, {
                    name: 'TRUST',
                    y: 5141
            }],
        }]
    });
}

// 3D column Percenatge chart with All Services Filter
function servicePercentChartColumn(){
    Highcharts.chart('servicePercentPie', {
        chart: {
            type: 'column',
            options3d: {
                enabled: true,
                alpha: 15,
                beta: 15,
                depth: 50,
                viewDistance: 25
            },
            events: {
                drilldown: function(e) {
                    if (!e.seriesOptions) {
                        // For Match DrillDown
                        var drilldowns = {
                            'KYC': {
                                stacking: 'normal',
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 10],
                                    ['14-12-2023', 5],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ],
                            },
                            'KYB': {
                                stacking: 'normal',
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 25],
                                    ['14-12-2023', 15],
                                    ['15-12-2023', 5],
                                    ['16-12-2023', 21],
                                    ['17-12-2023', 21],
                                ]
                            },
                            'AML': {
                                stacking: 'normal',
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 20],
                                    ['14-12-2023', 16],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ]
                            },
                            'SCAN': {
                                stacking: 'normal',
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 24],
                                    ['14-12-2023', 14],
                                    ['15-12-2023', 23],
                                    ['16-12-2023', 12],
                                    ['17-12-2023', 26],
                                ]
                            },
                            'SOCIAL': {
                                stacking: 'normal',
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 12],
                                    ['14-12-2023', 24],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 8],
                                    ['17-12-2023', 10],
                                ]
                            },
                            'TRUST': {
                                stacking: 'normal',
                                name: 'Match',
                                color: '#008000',
                                data: [
                                    ['13-12-2023', 14],
                                    ['14-12-2023', 3],
                                    ['15-12-2023', 15],
                                    ['16-12-2023', 13],
                                    ['17-12-2023', 21],
                                ]
                            },
                        },
                        // For No Match DrillDown
                        drilldowns2 = {
                            'KYC': {
                                stacking: 'normal',
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 13],
                                    ['14-12-2023', 15],
                                    ['15-12-2023', 15],
                                    ['16-12-2023', 24],
                                    ['17-12-2023', 23],
                                ]
                            },
                            'KYB': {
                                stacking: 'normal',
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 5],
                                    ['14-12-2023', 6],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 4],
                                    ['17-12-2023', 3],
                                ]
                            },
                            'AML': {
                                stacking: 'normal',
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 6],
                                    ['14-12-2023', 10],
                                    ['15-12-2023', 10],
                                    ['16-12-2023', 13],
                                    ['17-12-2023', 6],
                                ]
                            },
                            'SCAN': {
                                stacking: 'normal',
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 4],
                                    ['14-12-2023', 12],
                                    ['15-12-2023', 15],
                                    ['16-12-2023', 17],
                                    ['17-12-2023', 7],
                                ]
                            },
                            'SOCIAL': {
                                stacking: 'normal',
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 14],
                                    ['14-12-2023', 16],
                                    ['15-12-2023', 5],
                                    ['16-12-2023', 27],
                                    ['17-12-2023', 25],
                                ]
                            },
                            'TRUST': {
                                stacking: 'normal',
                                name: 'No Match',
                                color: '#d1d100',
                                data: [
                                    ['13-12-2023', 13],
                                    ['14-12-2023', 24],
                                    ['15-12-2023', 6],
                                    ['16-12-2023', 18],
                                    ['17-12-2023', 26],
                                ]
                            },
                        },
                        // For Failed DrillDown
                        drilldowns3 = {
                            'KYC': {
                                stacking: 'normal',
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 13],
                                    ['14-12-2023', 15],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9]
                                ]
                            },
                            'KYB': {
                                stacking: 'normal',
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 24],
                                    ['14-12-2023', 5],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ]
                            },
                            'AML': {
                                stacking: 'normal',
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 18],
                                    ['14-12-2023', 4],
                                    ['15-12-2023', 7],
                                    ['16-12-2023', 14],
                                    ['17-12-2023', 9],
                                ]
                            },
                            'SCAN': {
                                stacking: 'normal',
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 23],
                                    ['14-12-2023', 12],
                                    ['15-12-2023', 24],
                                    ['16-12-2023', 16],
                                    ['17-12-2023', 8],
                                ]
                            },
                            'SOCIAL': {
                                stacking: 'normal',
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 16],
                                    ['14-12-2023', 7],
                                    ['15-12-2023', 26],
                                    ['16-12-2023', 27],
                                    ['17-12-2023', 10],
                                ]
                            },
                            'TRUST': {
                                stacking: 'normal',
                                name: 'Failed',
                                color: '#ff0000',
                                data: [
                                    ['13-12-2023', 17],
                                    ['14-12-2023', 5],
                                    ['15-12-2023', 21],
                                    ['16-12-2023', 26],
                                    ['17-12-2023', 19],
                                ]
                            }
                        };
                        this.addSingleSeriesAsDrilldown(e.point, drilldowns[e.point.name]);
                        this.addSingleSeriesAsDrilldown(e.point, drilldowns2[e.point.name]);
                        this.addSingleSeriesAsDrilldown(e.point, drilldowns3[e.point.name]);
                        this.applyDrilldown();
                    }
                }
            },
        },
        xAxis: {
            type: 'category'
        },
        yAxis: {
            title: {
                enabled: false
            }
        },
        // tooltip: {
        //         headerFormat: '<b>{point.key}</b><br>',
        //         pointFormat: 'Percentage: {point.y}%',
        // },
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
            name: 'Services',
            color: '#E04A49',
            data: [{
                    name: 'KYC',
                    y: 45,
                    color: '#2caffe',
                    drilldown: 'KYC'
                }, {
                    name: 'KYB',
                    color: '#544fc5',
                    y: 70,
                    drilldown: 'KYB'
                },
                {
                    name: 'AML',
                    color: '#00e272',
                    y: 65,
                    drilldown: 'AML'
                },
                {
                    name: 'SCAN',
                    color: '#fe6a35',
                    y: 58,
                    drilldown: 'SCAN'
                },
                {
                    name: 'SOCIAL',
                    color: '#6b8abc',
                    y: 63,
                    drilldown: 'SOCIAL'
                },
                {
                    name: 'TRUST',
                    color: '#d568fb',
                    y: 40,
                    drilldown: 'TRUST'
                }
            ]
        }],
        drilldown: {
            series: []
        }
    });
}

// 3D column Hits Counts chart with All Services Filter
function serviceCountChartColumn(){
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
            categories: ['KYC', 'KYB', 'AML', 'SCAN', 'SOCIAL', 'TRUST']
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
            data: [5412, 5869, 7454, 3548, 7458, 5141],
            colorByPoint: true
        }]
    });
}

// load Services Report DataTable
function loadServiceTbl(){
    var dataTable = $('#service-table').DataTable();
    dataTable.destroy();
   
    $("#service-table").DataTable({
        data:[
            {
                "id":1,
                "service":"KYC",
                "percentage":"45%",
                "hitCount":"5412",
            },
            {
                "id":2,
                "service":"KYB",
                "percentage":"70%",
                "hitCount":"5869",
            },
            {
                "id":3,
                "service":"AML",
                "percentage":"65%",
                "hitCount":"7454",
            },
            {
                "id":4,
                "service":"SCAN",
                "percentage":"87%",
                "hitCount":"3598",
            },
            {
                "id":5,
                "service":"SOCIAL",
                "percentage":"68%",
                "hitCount":"7458",
            },
            {
                "id":7,
                "service":"TRUST",
                "percentage":"40%",
                "hitCount":"5141",
            },
        ],
        columns:[
            {data:"id",
            },
            {data:"service"},
            {data:"percentage"},
            {data:"hitCount"}
        ],
        
    });
    // return serviceTbl;
}