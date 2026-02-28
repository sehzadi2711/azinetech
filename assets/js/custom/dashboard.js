$(document).ready(function(){

            function duration($action,$duration){ 

               $.ajax({
                    url: "dashboard",
                    method: "POST",
                    data: {'action':$action,'duration':$duration,"_token": "{{ csrf_token() }}",'c_id':$('#id').val(),'serviceNm':$('#serviceNm').val()},
                    async: false,
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    dataType: "json",
                }).done(function(resultData) {
                     console.log('Soham!');
                     graph(resultData.graphData);
                     
                     serCount(resultData.count);

                     lastTrans(resultData.lateTrans);

                }).fail(function(jqXHR, textStatus, errorThrown ) {
                     
                  console.log(jqXHR);
                  console.log(errorThrown);
                  return false;

                    alert('Something went wrong.');
                    $('.spinner, .spinner-overlay').addClass('d-none');
                    $('body').css('overflow', 'auto');
                });
            }

            duration('',$('#duration').val());
            
            $('.duraion-btn').change(function(e){
               e.preventDefault();

               var actDur = '';

               if($(this).is(':checked')){
                  actDur = 'last30days';
               }else{
                  actDur = 'thismonth';
               }
                  
               duration('change',actDur);

               return false;
            });

            function graph(grapData){

               //start
               var myLineChart = new Chart("myAreaChart", {
                     type: "line",
                     data: {
                        labels: grapData.labels,
                        datasets: grapData.datasets
                     },
                     options: {
                        legend: {display: true,position:'bottom'},
                        scales: {
                        xAxes: [{
                           ticks: {
                              autoSkip: false,
                              maxRotation: 45,
                              minRotation: 45
                           }
                        }]
                  }
                     }
               });
               //end
            }
            
            function serCount(cntData){
               
               var html = '';
               $('.count-section').empty();
               
               $.each(cntData, function( key, value ) {
                  html += '<div class="col-lg-4">';
                        html += '<div class="card mb-4">';
                           html += '<div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">';
                              html += '<h3 class="m-0 font-weight-bold">IDM<span>'+value.service+'</span></h3>';
                           html += '</div>';
                           html += '<div class="card-body">';
                              html += '<div class="row no-gutters align-items-center">';
                                    html += '<div class="h2 mb-0 font-weight-bold text-gray-800">'+value.count+'</div>';
                              html += '</div>';
                           html += '</div>';
                        html += '</div>';
                     html += '</div>';
               });

               $('.count-section').append(html);
            }

            function lastTrans(trans){
               var html = '';

               $('tbody').empty();

               $.each(trans, function(key,value) {
                  html += '<tr>';
                  html += '<td>'+Number(key+1)+'</td>';
                  html += '<td>'+value.request_id+'</td>';
                  html += '<td><span class="badge badge-primary">'+value.service+'</span></td>';
                  html += '<td>'+value.request_at+'</td>';
                  html += '<td><a href="#"><i class="fa fa-eye fa-lg"></i></a></td>';
                  html += '</tr>';
               });

               $('tbody').html(html);
            }

            function search(){
                  
               $.ajax({
                    url: "transaction/search",
                    method: "POST",
                    data: {"_token": "{{ csrf_token() }}",'c_id':$('#id').val(),'id':$('#trreId').val()},
                    async: false,
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    dataType: "json",
                }).done(function(resultData) {
                     if(resultData > 0){                           
                        $.redirect("transaction",{"_token": "{{ csrf_token() }}",'c_id':$('#id').val(),'id':$('#trreId').val()},"POST");
                     }else{
                        alert('Record not found.');
                     }
                }).fail(function(jqXHR, textStatus, errorThrown ) {
                  console.log(jqXHR);
                  console.log(errorThrown);
                  return false;
                });
            }

      console.log($('meta[name=_token]').attr('content'));
});