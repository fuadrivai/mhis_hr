<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MHIS S.A.F.E. Poster — {{ $channel->branch?->name ?? 'MHIS' }}</title>
    <style>
        :root {
            --sage: #147d6f;
            --sage-dark: #0e5f54;
            --maroon: #7d1935;
            --ink: #1e293b;
            --muted: #64748b;
            --border: #dce5e2;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px 16px 40px;
            background: #eef3f1;
            color: var(--ink);
            font-family: "Segoe UI", Arial, sans-serif;
            line-height: 1.5;
        }

        .toolbar {
            width: min(100%, 780px);
            margin: 0 auto 18px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        }

        .btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            border: 0;
            font-weight: 700;
            font-size: 13.5px;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.12s ease, opacity 0.12s ease;
        }

        .btn:hover { transform: translateY(-1px); }
        .btn-png { background: var(--sage); color: #fff; }
        .btn-jpg { background: var(--maroon); color: #fff; }
        .btn-back { background: #f8fafc; color: var(--ink); border: 1px solid var(--border); }

        .canvas-stage {
            width: min(100%, 780px);
            margin: 0 auto;
            text-align: center;
        }

        .canvas-note {
            margin: 0 0 12px;
            font-size: 13px;
            color: var(--muted);
        }

        #safePosterCanvas {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
            border-radius: 18px;
            box-shadow: 0 22px 55px rgba(24, 52, 46, 0.14);
            background: #ffffff;
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('safe.settings.index') }}" class="btn btn-back">&larr; Back to Settings</a>
        <div class="btn-group">
            <button type="button" class="btn btn-png" id="downloadPngBtn">Download Poster PNG</button>
            <button type="button" class="btn btn-jpg" id="downloadJpgBtn">Download Poster JPG</button>
        </div>
    </div>

    <div class="canvas-stage">
        <p class="canvas-note">
            High-resolution poster (1400 &times; 1980 px) ready to print or share as an image — <strong>{{ $channel->branch?->name }}</strong>
            @if ($channel->organization) &bull; {{ $channel->organization->name }} @endif
            &bull; {{ $channel->location_label }}
        </p>
        <canvas id="safePosterCanvas" width="1400" height="1980" aria-label="MHIS S.A.F.E. Poster"></canvas>
    </div>

    <div id="hiddenQrScratch" style="display:none;"
         data-url="{{ $publicUrl }}"
         data-branch="{{ $channel->branch?->name ?? 'MHIS' }}"
         data-division="{{ $channel->organization?->name ?? 'Selectable on form' }}"
         data-location="{{ $channel->location_label }}"
         data-code="{{ $channel->code }}"
         data-logo="{{ asset('images/logo-mh.png') }}">
    </div>

    <script src="{{ asset('plugins/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script>
        (function () {
            var meta = document.getElementById('hiddenQrScratch');
            var publicUrl = meta.getAttribute('data-url');
            var branchName = meta.getAttribute('data-branch');
            var divisionName = meta.getAttribute('data-division');
            var locationLabel = meta.getAttribute('data-location');
            var channelCode = meta.getAttribute('data-code');
            var logoUrl = meta.getAttribute('data-logo');

            var canvas = document.getElementById('safePosterCanvas');
            var ctx = canvas.getContext('2d');
            var W = canvas.width;
            var H = canvas.height;

            function roundRect(x, y, w, h, r) {
                ctx.beginPath();
                ctx.moveTo(x + r, y);
                ctx.arcTo(x + w, y, x + w, y + h, r);
                ctx.arcTo(x + w, y + h, x, y + h, r);
                ctx.arcTo(x, y + h, x, y, r);
                ctx.arcTo(x, y, x + w, y, r);
                ctx.closePath();
            }

            function getWrappedLines(text, maxWidth) {
                var words = String(text || '').split(/\s+/);
                var lines = [];
                var line = '';
                for (var n = 0; n < words.length; n++) {
                    var testLine = line ? (line + ' ' + words[n]) : words[n];
                    if (ctx.measureText(testLine).width > maxWidth && line) {
                        lines.push(line);
                        line = words[n];
                    } else {
                        line = testLine;
                    }
                }
                if (line) {
                    lines.push(line);
                }
                return lines;
            }

            function wrapText(text, x, y, maxWidth, lineHeight, align) {
                var lines = getWrappedLines(text, maxWidth);
                var currY = y;
                ctx.textAlign = align || 'center';
                for (var i = 0; i < lines.length; i++) {
                    ctx.fillText(lines[i], x, currY);
                    currY += lineHeight;
                }
                return currY - lineHeight;
            }

            function fitTextFont(text, maxWidth, weight, startSize, minSize) {
                var size = startSize;
                while (size > minSize) {
                    ctx.font = weight + ' ' + size + 'px "Segoe UI", Arial, sans-serif';
                    if (ctx.measureText(text).width <= maxWidth) {
                        return size;
                    }
                    size -= 1;
                }
                ctx.font = weight + ' ' + minSize + 'px "Segoe UI", Arial, sans-serif';
                return minSize;
            }

            function buildQrImage(callback) {
                var lib = window.__Html5QrcodeLibrary__;
                var Writer = lib && lib.ZXing && lib.ZXing.BrowserQRCodeSvgWriter;
                if (!Writer) {
                    callback(null);
                    return;
                }
                var svg = new Writer().write(publicUrl, 440, 440);
                svg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
                svg.setAttribute('viewBox', '0 0 ' + svg.getAttribute('width') + ' ' + svg.getAttribute('height'));
                var xml = new XMLSerializer().serializeToString(svg);
                var blob = new Blob([xml], { type: 'image/svg+xml;charset=utf-8' });
                var url = URL.createObjectURL(blob);
                var img = new Image();
                img.onload = function () {
                    URL.revokeObjectURL(url);
                    callback(img);
                };
                img.onerror = function () {
                    callback(null);
                };
                img.src = url;
            }

            function loadLogo(callback) {
                var img = new Image();
                img.onload = function () { callback(img); };
                img.onerror = function () { callback(null); };
                img.src = logoUrl;
            }

            function renderPoster(logoImg, qrImg) {
                // Base white background
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, W, H);

                // Top decorative bar
                var topBarGrad = ctx.createLinearGradient(0, 0, W, 0);
                topBarGrad.addColorStop(0, '#147d6f');
                topBarGrad.addColorStop(0.55, '#2cb5a0');
                topBarGrad.addColorStop(1, '#7d1935');
                ctx.fillStyle = topBarGrad;
                ctx.fillRect(0, 0, W, 18);

                // Soft header gradient
                var hdrGrad = ctx.createLinearGradient(0, 18, W, 240);
                hdrGrad.addColorStop(0, '#eefaf7');
                hdrGrad.addColorStop(0.65, '#fffdf8');
                hdrGrad.addColorStop(1, '#fdf2f5');
                ctx.fillStyle = hdrGrad;
                ctx.fillRect(0, 18, W, 210);

                ctx.strokeStyle = '#dce5e2';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(0, 228);
                ctx.lineTo(W, 228);
                ctx.stroke();

                // Logo + School Name
                if (logoImg) {
                    var logoH = 92;
                    var logoW = (logoImg.width / logoImg.height) * logoH;
                    ctx.drawImage(logoImg, 72, 76, logoW, logoH);
                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#7d1935';
                    ctx.font = '800 28px "Segoe UI", Arial, sans-serif';
                    ctx.fillText('MUTIARA HARAPAN ISLAMIC SCHOOL', 72 + logoW + 24, 114);
                    ctx.fillStyle = '#52606d';
                    ctx.font = '600 21px "Segoe UI", Arial, sans-serif';
                    ctx.fillText('Child Protection & Safe School Culture Program', 72 + logoW + 24, 148);
                }

                // Branch Badge Pill
                var badgeText = branchName + (divisionName !== 'Selectable on form' ? ' • ' + divisionName : '');
                fitTextFont(badgeText, 410, '700', 22, 15);
                var bw = Math.min(460, ctx.measureText(badgeText).width + 52);
                roundRect(W - 72 - bw, 92, bw, 56, 28);
                ctx.fillStyle = '#7d1935';
                ctx.fill();
                ctx.fillStyle = '#ffffff';
                ctx.textAlign = 'center';
                ctx.fillText(badgeText, W - 72 - bw / 2, 128, bw - 32);

                // Eyebrow pill
                var eyeText = ('MHIS S.A.F.E. CORNER • ' + locationLabel).toUpperCase();
                fitTextFont(eyeText, 1140, '800', 21, 14);
                var ew = Math.min(1220, ctx.measureText(eyeText).width + 64);
                roundRect((W - ew) / 2, 276, ew, 48, 24);
                ctx.fillStyle = '#e4f4f1';
                ctx.fill();
                ctx.fillStyle = '#147d6f';
                ctx.textAlign = 'center';
                ctx.fillText(eyeText, W / 2, 308, ew - 40);

                // Main Headline
                ctx.fillStyle = '#7d1935';
                ctx.font = '800 62px "Segoe UI", Arial, sans-serif';
                ctx.fillText('Feel Safe, Be Kind, and Talk to Us!', W / 2, 398);

                // Subtitle
                ctx.fillStyle = '#52606d';
                ctx.font = '500 27px "Segoe UI", Arial, sans-serif';
                wrapText(
                    'A safe space for students, parents, and our school community to share concerns or report child protection issues openly or 100% anonymously.',
                    W / 2, 456, 1080, 38, 'center'
                );

                // 4 S-A-F-E Pillars
                var pillars = [
                    { l: 'S', t: 'Speak Up', s: 'Your voice matters' },
                    { l: 'A', t: 'Always Caring', s: 'We care about you' },
                    { l: 'F', t: 'Fairness & Inclusion', s: 'Everyone belongs' },
                    { l: 'E', t: 'Empathetic Community', s: 'We support each other' }
                ];
                var pGap = 24;
                var pMargin = 72;
                var pW = (W - pMargin * 2 - pGap * 3) / 4;
                for (var i = 0; i < pillars.length; i++) {
                    var px = pMargin + i * (pW + pGap);
                    var py = 548;
                    roundRect(px, py, pW, 186, 22);
                    ctx.fillStyle = '#f8fbfa';
                    ctx.fill();
                    ctx.strokeStyle = '#dce5e2';
                    ctx.lineWidth = 2;
                    ctx.stroke();

                    roundRect(px + pW / 2 - 30, py + 24, 60, 60, 16);
                    ctx.fillStyle = '#147d6f';
                    ctx.fill();
                    ctx.fillStyle = '#ffffff';
                    ctx.font = '800 32px "Segoe UI", Arial, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText(pillars[i].l, px + pW / 2, py + 65);

                    ctx.fillStyle = '#1e293b';
                    ctx.font = '700 23px "Segoe UI", Arial, sans-serif';
                    ctx.fillText(pillars[i].t, px + pW / 2, py + 122);

                    ctx.fillStyle = '#64748b';
                    ctx.font = '500 19px "Segoe UI", Arial, sans-serif';
                    ctx.fillText(pillars[i].s, px + pW / 2, py + 154);
                }

                // QR Stage Card
                roundRect(72, 774, W - 144, 600, 32);
                var qrStageGrad = ctx.createLinearGradient(0, 774, 0, 1374);
                qrStageGrad.addColorStop(0, '#f1faf7');
                qrStageGrad.addColorStop(1, '#ffffff');
                ctx.fillStyle = qrStageGrad;
                ctx.fill();
                ctx.save();
                ctx.setLineDash([12, 10]);
                ctx.strokeStyle = '#8cc7bc';
                ctx.lineWidth = 3;
                ctx.stroke();
                ctx.restore();

                // QR White Box
                roundRect(122, 834, 480, 480, 28);
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.strokeStyle = '#dce5e2';
                ctx.lineWidth = 2;
                ctx.stroke();

                if (qrImg) {
                    ctx.save();
                    ctx.imageSmoothingEnabled = false;
                    ctx.drawImage(qrImg, 152, 864, 420, 420);
                    ctx.restore();
                }

                // Right side QR instructions & chips
                var rx = 648;
                ctx.textAlign = 'left';
                ctx.fillStyle = '#147d6f';
                ctx.font = '800 38px "Segoe UI", Arial, sans-serif';
                ctx.fillText('Scan QR Code to Report Safely', rx, 895);

                ctx.fillStyle = '#52606d';
                ctx.font = '500 24px "Segoe UI", Arial, sans-serif';
                wrapText(
                    'Point your phone camera at this QR Code. Your report will be delivered confidentially to the Safeguarding Team for this branch.',
                    rx, 950, 620, 34, 'left'
                );

                var chips = [
                    { k: 'Branch:', v: branchName },
                    { k: 'Division:', v: divisionName },
                    { k: 'Poster Location:', v: locationLabel + ' (' + channelCode + ')' }
                ];
                var chipW = 632;
                var currChipY = 1072;
                for (var c = 0; c < chips.length; c++) {
                    ctx.font = '700 20px "Segoe UI", Arial, sans-serif';
                    var kw = ctx.measureText(chips[c].k).width;
                    ctx.font = '500 20px "Segoe UI", Arial, sans-serif';
                    var valMaxW = chipW - 44 - kw;
                    var valLines = getWrappedLines(chips[c].v, valMaxW).slice(0, 2);
                    var chipH = valLines.length > 1 ? 82 : 56;

                    roundRect(rx, currChipY, chipW, chipH, 14);
                    ctx.fillStyle = '#ffffff';
                    ctx.fill();
                    ctx.strokeStyle = '#dce5e2';
                    ctx.lineWidth = 2;
                    ctx.stroke();

                    ctx.save();
                    roundRect(rx + 2, currChipY + 2, chipW - 4, chipH - 4, 12);
                    ctx.clip();

                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#1e293b';
                    ctx.font = '700 20px "Segoe UI", Arial, sans-serif';
                    ctx.fillText(chips[c].k, rx + 18, currChipY + 35);

                    ctx.fillStyle = '#475569';
                    ctx.font = '500 20px "Segoe UI", Arial, sans-serif';
                    for (var l = 0; l < valLines.length; l++) {
                        ctx.fillText(valLines[l], rx + 26 + kw, currChipY + 35 + l * 27, valMaxW);
                    }
                    ctx.restore();

                    currChipY += chipH + 14;
                }

                // 3 How-to Cards
                var hows = [
                    { t: '1. TALK', d: 'Speak directly to your Homeroom Teacher, School Counselor, or any trusted adult at school.' },
                    { t: '2. WRITE', d: 'Drop a note in the S.A.F.E. box or submit this digital form openly or 100% anonymously.' },
                    { t: '3. TRACK', d: 'Save your Ticket Code & PIN after submission to check updates confidentially anytime.' }
                ];
                var hGap = 24;
                var hW = (W - 144 - hGap * 2) / 3;
                for (var h = 0; h < hows.length; h++) {
                    var hx = 72 + h * (hW + hGap);
                    var hy = 1418;
                    roundRect(hx, hy, hW, 250, 24);
                    ctx.fillStyle = '#fffaf3';
                    ctx.fill();
                    ctx.strokeStyle = '#f0dfc8';
                    ctx.lineWidth = 2;
                    ctx.stroke();

                    ctx.textAlign = 'left';
                    ctx.fillStyle = '#d97706';
                    ctx.font = '800 25px "Segoe UI", Arial, sans-serif';
                    ctx.fillText(hows[h].t, hx + 26, hy + 52);

                    ctx.fillStyle = '#52606d';
                    ctx.font = '500 22px "Segoe UI", Arial, sans-serif';
                    wrapText(hows[h].d, hx + 26, hy + 96, hW - 52, 32, 'left');
                }

                // Footer Bar
                ctx.fillStyle = '#f6f8f7';
                ctx.fillRect(0, H - 150, W, 150);
                ctx.strokeStyle = '#dce5e2';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(0, H - 150);
                ctx.lineTo(W, H - 150);
                ctx.stroke();

                ctx.textAlign = 'center';
                ctx.fillStyle = '#475569';
                ctx.font = '600 21px "Segoe UI", Arial, sans-serif';
                ctx.fillText('Strict confidentiality guaranteed under SOP-MHIS/SEC-X-001', W / 2, H - 95);

                ctx.fillStyle = '#147d6f';
                fitTextFont(publicUrl, W - 140, '700', 21, 14);
                ctx.fillText(publicUrl, W / 2, H - 52, W - 140);
            }

            loadLogo(function (logoImg) {
                buildQrImage(function (qrImg) {
                    renderPoster(logoImg, qrImg);
                });
            });

            function triggerDownload(mimeType, ext) {
                var link = document.createElement('a');
                link.download = 'MHIS-SAFE-Poster-' + channelCode + '.' + ext;
                link.href = canvas.toDataURL(mimeType, 0.95);
                link.click();
            }

            document.getElementById('downloadPngBtn').addEventListener('click', function () {
                triggerDownload('image/png', 'png');
            });

            document.getElementById('downloadJpgBtn').addEventListener('click', function () {
                triggerDownload('image/jpeg', 'jpg');
            });
        })();
    </script>
</body>
</html>
