/**
 * Confirms a cancellation request by setting a hidden field,
 * updating the submit action, and submitting the form.
 * @param {HTMLElement} link   The HTML element that triggers the cancel request
 * @param {string}      action The name for the 'submitType' field
 */
function confirmCancelRequest(link, action) {
  $('#cancelConfirm').val(1);
  $('#submitType').attr('name', action);
  $(btn).parents('form').trigger("submit");
}

$(function setupRequests() {
  $('#srr_cancel_selected .confirm__confirm').on("click", function cancelSelectedRequests(e) {
    e.preventDefault();
    confirmCancelRequest(this, 'cancelSelected');
  });
  $('#srr_cancel_all .confirm__confirm').on("click", function cancelAllRequests(e) {
    e.preventDefault();
    confirmCancelRequest(this, 'cancelAll');
  });

  // #todo: cover all requests
  // #todo: remove unnecessary cancels

  $('.confirm_cancel_no').on("click", function doNotCancelRequest(e) {
    e.preventDefault();
  });
  $('#update_selected').on("click", function updateSelected() {
    // Change submitType to indicate that this is not a cancel request:
    $('#submitType').attr('name', 'updateSelected');
  });

  /**
   * Adjust action button state based on checkbox status; to be called when checkboxes change.
   */
  function checkCheckboxes() {
    var checked = $('form[name="updateForm"] .checkbox-select-item:checked');
    if (checked.length > 0) {
      $('#update_selected').removeAttr('disabled');
      $('#cancelSelected').removeAttr('disabled');
    } else {
      $('#update_selected').attr('disabled', 'disabled');
      $('#cancelSelected').attr('disabled', 'disabled');
    }
  }

  $('form[name="updateForm"] .checkbox-select-item').on('change', checkCheckboxes);
  $('form[name="updateForm"] .checkbox-select-all').on('change', checkCheckboxes);
  $('#update_selected').removeClass('hidden');
  checkCheckboxes();
});
