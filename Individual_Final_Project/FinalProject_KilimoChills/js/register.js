// I decided to do this part on my own because I waanted it be secure especially for the password. 
// I wanted to make sure that the password is strong enough and meets the requirements before the user can register. 
// I also wanted to make sure that the market is required for vendors and optional for franchisees. 
// I also wanted to make sure that the staff accounts can't apply for a franchise. 

document.addEventListener("DOMContentLoaded", function () {
    var form = document.getElementById("registration-form");
    var passwordInput = document.getElementById("customer_pass");
    if (!form || !passwordInput) {
        return;
    }

    var rules = {
        "rule-length": function (v) { return v.length >= 8; },
        "rule-upper": function (v) { return /[A-Z]/.test(v); },
        "rule-lower": function (v) { return /[a-z]/.test(v); },
        "rule-number": function (v) { return /[0-9]/.test(v); },
        "rule-special": function (v) { return /[^A-Za-z0-9]/.test(v); }
    };

    function checkRules() {
        var value = passwordInput.value;
        var allPass = true;
        Object.keys(rules).forEach(function (id) {
            var ok = rules[id](value);
            document.getElementById(id).className = ok ? "valid" : "invalid";
            if (!ok) { allPass = false; }
        });
        return allPass;
    }

    passwordInput.addEventListener("input", checkRules);

    form.addEventListener("submit", function (event) {
        if (!checkRules()) {
            event.preventDefault();
            alert("Please make sure your password meets all five rules before registering.");
            passwordInput.focus();
        }
    });
});

// Market is required for vendors, optional for franchisees
document.addEventListener("DOMContentLoaded", function () {
    var market = document.getElementById("market_id");
    var hint = document.getElementById("market-hint");
    var radios = document.querySelectorAll("input[name=account_type]");
    if (!market || !radios.length) { return; }
    function update() {
        var checked = document.querySelector("input[name=account_type]:checked");
        var vendor = checked && checked.value !== "franchisee";
        market.required = vendor;
        hint.textContent = vendor ? "(where you sell)" : "(optional for franchisees)";
    }
    radios.forEach(function (r) { r.addEventListener("change", update); });
    update();
});
