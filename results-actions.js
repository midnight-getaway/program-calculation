    (function () {
        var impact = document.getElementById("impact-results");
        if (impact) {
            var reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            requestAnimationFrame(function () {
                impact.scrollIntoView({
                    behavior: reducedMotion ? "auto" : "smooth",
                    block: "start",
                });
                try {
                    impact.focus({ preventScroll: true });
                } catch (e) {
                    /* ignore */
                }
            });
        }

        var dataEl = document.getElementById("results-data");
        if (!dataEl) {
            return;
        }

        var data;
        try {
            data = JSON.parse(dataEl.textContent);
        } catch (e) {
            return;
        }

        /** Snapshot + page link for posts, Share sheet, and social text fields */
        function shareBodyWithUrl() {
            var snap = data.snapshot || data.text;
            return snap + "\n\n" + window.location.href;
        }

        var downloadBtn = document.getElementById("download-results");
        var shareBtn = document.getElementById("share-results");
        var statusEl = document.getElementById("share-status");
        var socialHintEl = document.getElementById("social-hint");

        function setStatus(msg) {
            if (statusEl) {
                statusEl.textContent = msg || "";
            }
        }

        function setSocialHint(msg) {
            if (socialHintEl) {
                socialHintEl.textContent = msg || "";
            }
        }

        function truncateText(s, max) {
            if (s.length <= max) {
                return s;
            }
            return s.slice(0, Math.max(0, max - 1)) + "…";
        }

        /**
         * Clipboard API only works on HTTPS (or localhost). Falls back to execCommand for HTTP / older browsers.
         */
        function copyTextToClipboard(text) {
            return new Promise(function (resolve, reject) {
                function copyViaExecCommand() {
                    var ta = document.createElement("textarea");
                    ta.value = text;
                    ta.setAttribute("readonly", "");
                    ta.style.cssText = "position:fixed;top:0;left:0;width:2px;height:2px;padding:0;border:0;opacity:0;";
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    ta.setSelectionRange(0, text.length);
                    var ok = false;
                    try {
                        ok = document.execCommand("copy");
                    } catch (e) {
                        ok = false;
                    }
                    document.body.removeChild(ta);
                    return ok;
                }

                if (navigator.clipboard && typeof navigator.clipboard.writeText === "function") {
                    navigator.clipboard.writeText(text).then(resolve).catch(function () {
                        if (copyViaExecCommand()) {
                            resolve();
                        } else {
                            reject(new Error("copy failed"));
                        }
                    });
                } else {
                    if (copyViaExecCommand()) {
                        resolve();
                    } else {
                        reject(new Error("copy failed"));
                    }
                }
            });
        }

        function openSocialShare(platform) {
            var pageUrl = encodeURIComponent(window.location.href);
            var body = shareBodyWithUrl();
            setSocialHint("");

            if (platform === "instagram") {
                copyTextToClipboard(body).then(
                    function () {
                        setSocialHint(
                            "Copied! Open the Instagram app or instagram.com and paste into a post, story, or DM."
                        );
                    },
                    function () {
                        setSocialHint(
                            "Could not copy automatically. Use Download PDF, open Instagram, then paste from the file—or use Share to copy."
                        );
                    }
                );
                return;
            }

            if (platform === "linkedin" || platform === "facebook") {
                setSocialHint(
                    "Opens the share window for this page. Paste your snapshot from Share or Instagram copy if you want metrics in the post."
                );
            }

            var url;
            if (platform === "x") {
                url = "https://twitter.com/intent/tweet?text=" + encodeURIComponent(truncateText(body, 260));
            } else if (platform === "linkedin") {
                url = "https://www.linkedin.com/sharing/share-offsite/?url=" + pageUrl;
            } else if (platform === "facebook") {
                url = "https://www.facebook.com/sharer/sharer.php?u=" + pageUrl;
            } else if (platform === "threads") {
                url = "https://www.threads.net/intent/post?text=" + encodeURIComponent(truncateText(body, 500));
            } else if (platform === "whatsapp") {
                url = "https://wa.me/?text=" + encodeURIComponent(truncateText(body, 3800));
            } else {
                return;
            }

            window.open(url, "_blank", "noopener,noreferrer");
        }

        document.querySelectorAll(".btn-social[data-social]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var platform = btn.getAttribute("data-social");
                if (platform) {
                    openSocialShare(platform);
                }
            });
        });

        function downloadPdf(text, baseName) {
            var jspdfModule = window.jspdf;
            if (!jspdfModule || !jspdfModule.jsPDF) {
                return false;
            }
            var JsPDF = jspdfModule.jsPDF;
            var doc = new JsPDF({ unit: "mm", format: "letter" });
            var margin = 15;
            var pageHeight = doc.internal.pageSize.getHeight();
            var pageWidth = doc.internal.pageSize.getWidth();
            var maxWidth = pageWidth - 2 * margin;
            doc.setFont("helvetica", "normal");
            doc.setFontSize(10);
            var lineHeight = 5;
            var y = margin;
            var paragraphs = text.split(/\r?\n/);
            paragraphs.forEach(function (para) {
                if (para === "") {
                    y += lineHeight * 0.45;
                    return;
                }
                var lines = doc.splitTextToSize(para, maxWidth);
                lines.forEach(function (line) {
                    if (y + lineHeight > pageHeight - margin) {
                        doc.addPage();
                        y = margin;
                    }
                    doc.text(line, margin, y);
                    y += lineHeight;
                });
                y += lineHeight * 0.2;
            });
            var name = baseName || "budget-impact-results.pdf";
            if (name.slice(-4).toLowerCase() !== ".pdf") {
                name = name.replace(/\.txt$/i, "") + ".pdf";
            }
            doc.save(name);
            return true;
        }

        function downloadTextFallback(text, filename) {
            var blob = new Blob([text], { type: "text/plain;charset=utf-8" });
            var url = URL.createObjectURL(blob);
            var a = document.createElement("a");
            a.href = url;
            a.download = filename.replace(/\.pdf$/i, ".txt");
            a.rel = "noopener";
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        }

        if (downloadBtn) {
            downloadBtn.addEventListener("click", function () {
                var name = data.filename || "budget-impact-results.pdf";
                if (downloadPdf(data.text, name)) {
                    setStatus("");
                } else {
                    downloadTextFallback(data.text, name);
                    setStatus("PDF library unavailable—downloaded as a text file instead.");
                }
            });
        }

        if (shareBtn) {
            shareBtn.addEventListener("click", function () {
                var title = "Budget & Impact — results snapshot";
                var payload = {
                    title: title,
                    text: shareBodyWithUrl(),
                    url: window.location.href,
                };

                if (navigator.share) {
                    navigator
                        .share(payload)
                        .then(function () {
                            setStatus("");
                        })
                        .catch(function (err) {
                            if (err && err.name === "AbortError") {
                                return;
                            }
                            copyFallback();
                        });
                } else {
                    copyFallback();
                }
            });
        }

        function copyFallback() {
            copyTextToClipboard(shareBodyWithUrl()).then(
                function () {
                    setStatus(
                        "Results snapshot copied—paste into a post, message, or email. Use Download PDF for the full report."
                    );
                },
                function () {
                    setStatus("Could not copy. Try Download PDF for the full report.");
                }
            );
        }
    })();
