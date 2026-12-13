
// Quick checks in the browser for forms with data-validate
// the message shows under the field, the server always checks again
document.addEventListener("DOMContentLoaded", function () {
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            var firstBad = null;

            form.querySelectorAll("input, select, textarea").forEach(function (field) {
                var errorBox = form.querySelector('.field-error[data-for="' + field.name + '"]');
                var value = (field.value || "").trim();
                var message = "";

                if (field.required && value === "") {
                    message = "This field is required.";
                } else if (field.type === "email" && value !== "" && !emailPattern.test(value)) {
                    message = "Please enter a valid email address.";
                } else if (field.dataset.pattern && value !== "" && !(new RegExp(field.dataset.pattern)).test(value)) {
                    message = field.dataset.patternMessage || "Please check this value.";
                } else if (field.maxLength > 0 && value.length > field.maxLength) {
                    message = "Too long (maximum " + field.maxLength + " characters).";
                }

                if (errorBox) {
                    errorBox.textContent = message;
                }
                if (message && !firstBad) {
                    firstBad = field;
                }
            });

            if (firstBad) {
                event.preventDefault();
                firstBad.focus();
                return;
            }

            // Stop double submissions
            var button = form.querySelector("button[type=submit]");
            if (button && button.dataset.loading) {
                button.disabled = true;
                button.textContent = button.dataset.loading;
            }
        });
    });
});
