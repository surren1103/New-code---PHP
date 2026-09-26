$(document).ready(function() {
  callDatepicker();

  $('#override_date').change(function() {
    var selectedDate = $(this).val();
    if(selectedDate) {
      var dateObj = new Date(selectedDate);
      var dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
      var dayName = dayNames[dateObj.getDay()];
      $('#day_name').val(dayName);
    }
  });

  $('#addOverrideBtn').click(function() {
    addNewOverride();
  });
});

function callDatepicker() {
  $('#override_date').datepicker({
    dateFormat: 'dd-mm-yy',
    minDate: 0
  });
}

function editOverride(id, categoryName, date, day, inTime, outTime, description, categoryId) {
  var formattedDate = formatDateForPicker(date);
  $('.staff-category-checkbox').prop('checked', false);
  $('.staff-category-checkbox[value="' + categoryId + '"]').prop('checked', true);
  $('#override_date').val(formattedDate);
  $('#day_name').val(day);
  $('#in_time').val(inTime);
  $('#out_time').val(outTime);
  $('#description').val(description);
  $('#override_id').val(id);
  $('#saveBtn').text('Update Override');

  $('html, body').animate({scrollTop: 0}, 'slow');
}

function addNewOverride() {
  resetForm();
  $('html, body').animate({scrollTop: 0}, 'slow');
}

function resetForm() {
  $('.staff-category-checkbox').prop('checked', false);
  $('#override_date').val('');
  $('#day_name').val('');
  $('#in_time').val('');
  $('#out_time').val('');
  $('#description').val('');
  $('#override_id').val('Add New');
  $('#saveBtn').text('Save Override');
}

function setDeleteId(id) {
  console.log('Delete ID set to:', id);
  $('#delete_override_id').val(id);
  console.log('Field value:', $('#delete_override_id').val());
  window.isDeleting = true;
}

function deleteOverrideAndReload() {
  if(confirm('Are you sure you want to delete this special day override?')) {
    var override_id = $('#override_id').val();
    $.ajax({
      type: 'POST',
      url: 'staff_special_day_override.php',
      data: {
        delete: 'Confirm',
        override_id: override_id,
        form_reset: $('input[name="form_reset"]').val()
      },
      success: function(response) {
        location.reload();
      },
      error: function() {
        alert('Error deleting override');
      }
    });
  }
}

function formatDateForPicker(dateStr) {
  var parts = dateStr.split('-');
  if(parts.length === 3) {
    return parts[2] + '-' + parts[1] + '-' + parts[0];
  }
  return dateStr;
}

function validateForm() {
  var checkedCategories = $('.staff-category-checkbox:checked').length;
  var date = $('#override_date').val();
  var inTime = $('#in_time').val();
  var outTime = $('#out_time').val();

  if(checkedCategories === 0 || !date || !inTime || !outTime) {
    alert('Please select at least one category and fill all required fields');
    return false;
  }

  if(!validateTime(inTime) || !validateTime(outTime)) {
    alert('Please enter time in HH:MM format');
    return false;
  }

  return true;
}

function validateTime(timeStr) {
  var regex = /^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/;
  return regex.test(timeStr);
}

window.isDeleting = false;

$('#signupForm').submit(function(e) {
  if(window.isDeleting) {
    window.isDeleting = false;
    return true;
  }

  if(!validateForm()) {
    e.preventDefault();
    return false;
  }
});
