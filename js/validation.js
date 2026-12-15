$(document).ready(function () {


  function validateField(input) {
    let field = $(input);
    let rawVal = field.val();
    let value = (rawVal !== null && rawVal !== undefined)
      ? (typeof rawVal === 'string' ? rawVal.trim() : String(rawVal).trim())
      : "";

    let name = field.attr("name") || "";
    let id = field.attr("id") || "";

    // Resolve or automatically create error feedback element
    let errorSpan = null;
    if (name) {
      errorSpan = $(document.getElementById(name + "Error"));
    }
    if ((!errorSpan || !errorSpan.length) && id) {
      errorSpan = $(document.getElementById(id + "Error"));
    }
    if (!errorSpan || !errorSpan.length) {
      errorSpan = field.siblings(".invalid-feedback");
    }
    if (!errorSpan || !errorSpan.length) {
      errorSpan = field.closest(".input-group").siblings(".invalid-feedback");
    }
    if (!errorSpan || !errorSpan.length) {
      let errId = (name || id || "field_" + Math.random().toString(36).substring(2, 8)) + "Error";
      errorSpan = $('<div id="' + errId + '" class="invalid-feedback"></div>');
      if (field.closest(".input-group").length) {
        field.closest(".input-group").after(errorSpan);
      } else {
        field.after(errorSpan);
      }
    }

    let validationType = (field.data("validation") || "").toString();

    // Auto-detect rules from HTML5 attributes if data-validation is not set
    if (!validationType) {
      if (field.prop("required") || field.attr("required") !== undefined) {
        validationType += " required";
      }
      if (field.attr("type") === "email") {
        validationType += " email";
      }
      if (field.attr("type") === "number") {
        validationType += " numeric";
      }
    }

    let minLength = field.data("min") || 0;
    let maxLength = field.data("max") || 9999;
    let minVal = field.data("min-val") !== undefined ? parseFloat(field.data("min-val")) : (field.attr("min") ? parseFloat(field.attr("min")) : null);
    let maxVal = field.data("max-val") !== undefined ? parseFloat(field.data("max-val")) : (field.attr("max") ? parseFloat(field.attr("max")) : null);
    let errorMessage = "";

    if (validationType.trim() !== "") {
      // 1. Required Check
      if (validationType.includes("required")) {
        if (field.is("select")) {
          let selIndex = field.find("option:selected").index();
          let selVal = field.val();
          if (!selVal || selVal === "" || selIndex === 0 && (!field.find("option:selected").attr("value") || field.find("option:selected").attr("value") === "")) {
            errorMessage = field.data("msg-required") || "This field is required.";
          }
        } else if (field.attr("type") === "checkbox") {
          if (!field.is(":checked")) {
            errorMessage = field.data("msg-required") || "This field is required.";
          }
        } else if (value === "") {
          errorMessage = field.data("msg-required") || "This field is required.";
        }
      }

      // 2. Email Check
      if (!errorMessage && validationType.includes("email") && value !== "") {
        let emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        if (!emailPattern.test(value)) {
          errorMessage = "Please enter a valid email address.";
        }
      }

      // 3. Strong Password Check
      if (!errorMessage && validationType.includes("strongPassword") && value !== "") {
        let pwdRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,25}$/;
        if (!pwdRegex.test(value)) {
          errorMessage = "Password must be at least 8 characters, include uppercase, lowercase, number, and special character.";
        }
      }

      // 4. Confirm Password Check
      if (!errorMessage && validationType.includes("confirmPassword")) {
        let confirmPassword = value;
        let password = $("#" + field.data("password-id")).val();
        let passVal = (password !== null && password !== undefined) ? String(password).trim() : "";
        if (confirmPassword !== passVal) {
          errorMessage = "Passwords do not match.";
        }
      }

      // 5. Terms Check
      if (!errorMessage && validationType.includes("terms") && !field.is(":checked")) {
        errorMessage = "You must agree to the Terms & Conditions.";
      }

      // 6. Alpha Check
      if (!errorMessage && validationType.includes("alpha") && value !== "" && !/^[A-Za-z\s]+$/.test(value)) {
        errorMessage = "Only letters are allowed.";
      }

      // 7. Numeric Check
      if (!errorMessage && validationType.includes("numeric") && value !== "" && !/^[0-9]+(\.[0-9]+)?$/.test(value)) {
        errorMessage = "Only numbers are allowed.";
      }

      // 8. Future Date Check
      if (!errorMessage && validationType.includes("futureDate") && value !== "") {
        let todayStr = new Date().toISOString().split("T")[0];
        if (value < todayStr) {
          errorMessage = "Date cannot be in the past.";
        }
      }

      // 9. Time Format Check
      if (!errorMessage && validationType.includes("time") && value !== "") {
        let timeRegex = /^(0?[1-9]|1[0-2]):[0-5][0-9]\s*(?:AM|PM|am|pm)$|^([01]?[0-9]|2[0-3]):[0-5][0-9]$/;
        if (!timeRegex.test(value)) {
          errorMessage = "Please enter a valid time (e.g. 07:45 PM).";
        }
      }

      // 10. Min Numeric Value Check
      if (!errorMessage && validationType.includes("minVal") && minVal !== null && value !== "") {
        let num = parseFloat(value);
        if (isNaN(num) || num < minVal) {
          errorMessage = `Value must be at least ${minVal}.`;
        }
      }

      // 11. Max Numeric Value Check
      if (!errorMessage && validationType.includes("maxVal") && maxVal !== null && value !== "") {
        let num = parseFloat(value);
        if (isNaN(num) || num > maxVal) {
          errorMessage = `Value cannot exceed ${maxVal}.`;
        }
      }

      // 12. Min Length Check
      if (!errorMessage && validationType.includes("min") && value.length < minLength) {
        errorMessage = `Must be at least ${minLength} characters.`;
      }

      // 13. Max Length Check
      if (!errorMessage && validationType.includes("max") && value.length > maxLength) {
        errorMessage = `Must be less than ${maxLength+1} characters.`;
      }

      let target = field.attr("type") === "checkbox"
        ? $('input[name="' + field.attr("name") + '"]')
        : field;

      // Apply classes and text
      if (errorMessage) {
        if (errorSpan && errorSpan.length) {
          errorSpan.text(errorMessage).show();
        }
        target.addClass("is-invalid").removeClass("is-valid");
      } else {
        if (errorSpan && errorSpan.length) {
          errorSpan.text("").hide();
        }
        target.removeClass("is-invalid");
        if (value !== "") {
          target.addClass("is-valid");
        }
      }
    }
  }

  // Real-time input, change, and blur validation
  $(document).on("input change blur", "input, textarea, select", function () {
    validateField(this);
  });

  window.validateField = validateField;

  window.validateForm = function (formElement) {
    let isValid = true;
    let firstInvalid = null;

    $(formElement)
      .find("input, textarea, select")
      .each(function () {
        if ($(this).is(":hidden:not(select)") || $(this).prop("disabled") || $(this).attr("type") === "hidden") {
          return;
        }
        validateField(this);
        if ($(this).hasClass("is-invalid")) {
          isValid = false;
          if (!firstInvalid) firstInvalid = $(this);
        }
      });

    if (!isValid && firstInvalid) {
      firstInvalid.focus();
    }
    return isValid;
  };

  // Form submission handler
  $(document).on("submit", "form", function (e) {
    let form = $(this);
    let isValid = window.validateForm(form);

    if (!isValid) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      return false;
    }

    // If valid and this is a modal form without a server action
    let modal = form.closest(".modal");
    if (modal.length && (!form.attr("action") || form.attr("action") === "#")) {
      e.preventDefault();
      if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
        let modalInstance = bootstrap.Modal.getInstance(modal[0]);
        if (modalInstance) {
          modalInstance.hide();
        }
      }
      setTimeout(function () {
        form[0].reset();
        form.find(".is-valid, .is-invalid").removeClass("is-valid is-invalid");
        form.find(".invalid-feedback").hide().text("");
      }, 400);
      return false;
    }
  });
});


  /**
   * CineSpots - Universal Simple Form Validation
   *
   * Supported validation rules:
   *  - required: Field must not be empty (or select must not be first/empty option, or checkbox must be checked)
   *  - email: Valid email address format
   *  - numeric: Only numbers (integers or decimals)
   *  - alpha: Only letters and spaces
   *  - strongPassword: Min 8 chars, uppercase, lowercase, number, special char
   *  - confirmPassword: Matches password input specified by data-password-id
   *  - futureDate: Date cannot be earlier than today
   *  - time: Valid 12h or 24h time format (e.g. 07:45 PM or 19:45)
   *  - minVal: Numeric value >= data-min-val
   *  - maxVal: Numeric value <= data-max-val
   *  - min: Length >= data-min
   *  - max: Length <= data-max
   *  - terms: Checkbox must be checked
   */