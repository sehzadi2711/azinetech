$(document).ready(function(){

    var parts = $(location).attr('href').split("/");
            
    var last_part = parts[parts.length-1];

    $('.duraion-btn').change(function(e){

        e.preventDefault();

        console.log('Soham!');
    });
});