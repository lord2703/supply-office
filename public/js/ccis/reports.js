/* CCIS reports page: filters and print. */

document.getElementById('rptSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#rptTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

function printReport() {
    const rows = Array.from(document.querySelectorAll('#rptTable tbody tr'))
                      .filter(r => r.style.display !== 'none');
    const period = window.PAGE_CONFIG.period;

    let body = `<html><head><title>CCIS Request Report</title><style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        .print-logo {
            display: block;
            width: 58px;
            height: 58px;
            margin: 0 auto 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            padding: 24px 32px;
            color: #111;
        }

        h1 {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            text-align: center;
            letter-spacing: 0.5px;
        }

        h2 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
            margin: 4px 0 2px;
        }

        .sub {
            text-align: center;
            font-size: 11px;
            color: #555;
            margin-bottom: 12px;
        }

        .meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 11px;
            background: #f8f9fc;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 8px 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th {
            background: #1e293b;
            color: #fff;
            padding: 6px 8px;
            font-size: 10px;
            text-transform: uppercase;
            text-align: left;
        }

        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }

        tr:nth-child(even) td {
            background: #f8f9fc;
        }

        .ft {
            text-align: center;
            margin-top: 14px;
            font-size: 10px;
            color: #64748b;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
        }
    </style></head><body>`;

    // Table text and the user's name are escaped before being written into the page.
    body += `<img src="${location.origin}/images/ua-logo.png" alt="University of Antique logo" class="print-logo">`;
    body += `<h1>University of Antique — Tario-Lim Memorial Campus</h1>`;
    body += `<h2>CCIS Department — Supply Request Report</h2>`;
    body += `<div class="sub">Generated: ${new Date().toLocaleString()}</div>`;
    body += `<div class="meta"><span><strong>Requested By:</strong> ${escapeHtml(window.PAGE_CONFIG.userName)}</span><span><strong>Period:</strong> ${escapeHtml(period)}</span><span><strong>Total Records:</strong> ${rows.length}</span></div>`;
    body += `<table><thead><tr><th>#</th><th>Item</th><th>Activity</th><th>Category</th><th>Qty Req.</th><th>Qty Approved</th><th>Unit</th><th>Purpose</th><th>Date</th><th>Status</th></tr></thead><tbody>`;

    rows.forEach((r, i) => {
        const c = r.querySelectorAll('td');
        body += `<tr>${Array.from(c).map((td, idx) => `<td>${idx === 0 ? i + 1 : escapeHtml(td.innerText)}</td>`).join('')}</tr>`;
    });

    body += `</tbody></table><div class="ft">Supply Office · University of Antique – TLMC · Printed: ${new Date().toLocaleString()}</div></body></html>`;

    const w = window.open('', '_blank');
    w.document.write(body);
    w.document.close();
    w.onload = () => w.print();
}