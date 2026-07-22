/* global wcsd_i18n */
jQuery(document).ready(function ($) {

  // Visibility controller for quantity rule sections
  function updateQuantityRulesVisibility() {
    var usePredefined = $("#wcsd-predefined-rules-toggle").is(":checked");
    var useCustom = $("#wcsd-custom-rules-toggle").is(":checked");

    if (usePredefined) {
      $("#wcsd-predefined-desc").show();
      $("#wcsd-custom-rules-toggle-row").hide();
      $("#wcsd-custom-rules-section").hide();
    } else {
      $("#wcsd-predefined-desc").hide();
      $("#wcsd-custom-rules-toggle-row").show();
      $("#wcsd-custom-rules-section").toggle(useCustom);
    }
  }

  $("#wcsd-predefined-rules-toggle").on("change", function () {
    updateQuantityRulesVisibility();
  });

  $("#wcsd-custom-rules-toggle").on("change", function () {
    updateQuantityRulesVisibility();
  });

  // Run on page load
  updateQuantityRulesVisibility();

  // Add new quantity rule row
  $("#wcsd-add-rule").on("click", function (e) {
    e.preventDefault();

    var index = $("#wcsd-quantity-rules .wcsd-rule-row").length;
    var newRow =
      '<div class="wcsd-rule-row">' +
        '<label>' +
          wcsd_i18n.min_qty +
          '<input type="number" name="wcsd_settings[quantity_rules][' + index + '][min_qty]" value="" class="small-text">' +
        '</label>' +
        '<label>' +
          wcsd_i18n.max_qty +
          '<input type="number" name="wcsd_settings[quantity_rules][' + index + '][max_qty]" value="" class="small-text" placeholder="' + wcsd_i18n.unlimited + '">' +
        '</label>' +
        '<label>' +
          wcsd_i18n.discount_pct +
          '<input type="number" step="0.01" name="wcsd_settings[quantity_rules][' + index + '][discount]" value="" class="small-text">' +
        '</label>' +
        '<label>' +
          wcsd_i18n.label_optional +
          '<input type="text" name="wcsd_settings[quantity_rules][' + index + '][label]" value="" class="regular-text" placeholder="' + wcsd_i18n.label_placeholder + '">' +
        '</label>' +
        '<button type="button" class="button wcsd-remove-rule">' + wcsd_i18n.remove + '</button>' +
      '</div>';

    $("#wcsd-quantity-rules").append(newRow);
  });

  // Remove a quantity rule row (keep at least one)
  $(document).on("click", ".wcsd-remove-rule", function (e) {
    e.preventDefault();

    if ($("#wcsd-quantity-rules .wcsd-rule-row").length > 1) {
      $(this).closest(".wcsd-rule-row").remove();

      // Reindex remaining rows so POST data array is contiguous
      $("#wcsd-quantity-rules .wcsd-rule-row").each(function (index) {
        $(this)
          .find("input")
          .each(function () {
            var name = $(this).attr("name");
            name = name.replace(/\[\d+\]/, "[" + index + "]");
            $(this).attr("name", name);
          });
      });
    } else {
      alert(wcsd_i18n.min_one_rule);
    }
  });
});
