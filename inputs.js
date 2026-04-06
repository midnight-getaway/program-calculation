/**
 * Block scientific notation (e/E/+) in numeric fields and cap decimal places while typing.
 */
(function () {
    function singleDot(s) {
        var i = s.indexOf(".");
        if (i === -1) {
            return s;
        }
        return s.slice(0, i + 1) + s.slice(i + 1).replace(/\./g, "");
    }

    function clampDecimals(raw, max) {
        if (max <= 0) {
            return raw.replace(/\D/g, "");
        }
        var cleaned = singleDot(raw.replace(/[^\d.]/g, ""));
        var firstDot = cleaned.indexOf(".");
        if (firstDot === -1) {
            return cleaned;
        }
        var intPart = cleaned.slice(0, firstDot);
        var decPart = cleaned.slice(firstDot + 1).replace(/\./g, "");
        decPart = decPart.slice(0, max);
        return intPart + "." + decPart;
    }

    document.querySelectorAll("input.input-num").forEach(function (el) {
        var maxDec = el.hasAttribute("data-max-decimals")
            ? parseInt(el.getAttribute("data-max-decimals"), 10)
            : null;
        var integerOnly = el.hasAttribute("data-integer");

        el.addEventListener("keydown", function (e) {
            if (e.key === "e" || e.key === "E" || e.key === "+") {
                e.preventDefault();
                return;
            }
            if (integerOnly && (e.key === "." || e.key === ",")) {
                e.preventDefault();
            }
        });

        el.addEventListener("input", function () {
            if (integerOnly) {
                var v = el.value.replace(/\D/g, "");
                el.value = v;
                return;
            }
            if (maxDec !== null && !isNaN(maxDec)) {
                var cur = el.value;
                var clamped = clampDecimals(cur, maxDec);
                if (clamped !== cur) {
                    el.value = clamped;
                }
            }
        });

        el.addEventListener("blur", function () {
            var v = el.value.trim();
            if (v === "") {
                return;
            }
            if (integerOnly) {
                return;
            }
            if (v.startsWith(".")) {
                el.value = "0" + v;
            } else if (v.endsWith(".")) {
                el.value = v.slice(0, -1);
            }
        });

        el.addEventListener("paste", function (e) {
            e.preventDefault();
            var paste = (e.clipboardData || window.clipboardData).getData("text");
            if (integerOnly) {
                el.value = paste.replace(/\D/g, "");
                return;
            }
            var cleaned = paste.replace(/[^\d.]/g, "");
            if (maxDec !== null && !isNaN(maxDec)) {
                el.value = clampDecimals(cleaned, maxDec);
            } else {
                el.value = cleaned;
            }
        });
    });
})();
