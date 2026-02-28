
$(document).ready(function() {
  
  $(".loader").delay(500).fadeOut("slow");
  $("#overlayer").delay(500).fadeOut("slow");

    $("#success-alert").fadeTo(4500, 1000).fadeOut("slow", function() {
      $("#success-alert").fadeOut("slow");
    });

    
});
