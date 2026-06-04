jQuery(document).ready(function ($) {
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

  updateQuantityRulesVisibility();

  // Add new quantity rule
  $("#wcsd-add-rule").on("click", function (e) {
    e.preventDefault();

    var index = $("#wcsd-quantity-rules .wcsd-rule-row").length;
    var newRow = `
            <div class="wcsd-rule-row">
                <label>
                    Min Qty:
                    <input type="number" name="wcsd_settings[quantity_rules][${index}][min_qty]" value="" class="small-text">
                </label>
                <label>
                    Max Qty:
                    <input type="number" name="wcsd_settings[quantity_rules][${index}][max_qty]" value="" class="small-text" placeholder="0=unlimited">
                </label>
                <label>
                    Discount %:
                    <input type="number" step="0.01" name="wcsd_settings[quantity_rules][${index}][discount]" value="" class="small-text">
                </label>
                <label>
                    Label:
                    <input type="text" name="wcsd_settings[quantity_rules][${index}][label]" value="" class="regular-text" placeholder="e.g. 2 or 3 tyres">
                </label>
                <button type="button" class="button wcsd-remove-rule">Remove</button>
            </div>
        `;

    $("#wcsd-quantity-rules").append(newRow);
  });

  // Remove quantity rule
  $(document).on("click", ".wcsd-remove-rule", function (e) {
    e.preventDefault();

    if ($("#wcsd-quantity-rules .wcsd-rule-row").length > 1) {
      $(this).closest(".wcsd-rule-row").remove();

      // Reindex the remaining rows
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
      alert("You must have at least one rule.");
    }
  });
});
