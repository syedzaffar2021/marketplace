<!DOCTYPE html>
<html>
<head>
    <title>Print Voucher - <?= $item['voucher_no'] ?></title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        .voucher-box { border: 2px solid #333; padding: 20px; width: 500px; margin: auto; }
        .header { text-align: center; border-bottom: 1px solid #ccc; }
        .details { margin: 20px 0; line-height: 1.6; }
        .signature-space { margin-top: 50px; display: flex; justify-content: space-between; }
        
        /* The Print Trick */
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .voucher-box { border: 1px solid #000; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align:center; margin-bottom: 20px;">
        <button onclick="window.print()">Click to Print Now</button>
        <a href="/petty-cash">Back to List</a>
    </div>

    <div class="voucher-box">
        <div class="header">
            <h2>PETTY CASH VOUCHER</h2>
            <p><strong>Voucher No:</strong> <?= $item['voucher_no'] ?></p>
        </div>

        <div class="details">
            <p><strong>Date:</strong> <?= $item['transaction_date'] ?></p>
            <p><strong>Type:</strong> <?= strtoupper($item['type']) ?></p>
            <p><strong>Category:</strong> <?= $item['category'] ?></p>
            <p><strong>Amount:</strong> $<?= number_format($item['amount'], 2) ?></p>
            <p><strong>Description:</strong> <?= $item['description'] ?></p>
        </div>

        <div class="signature-space">
            <div>___________________<br>Prepared By</div>
            <div>___________________<br>Approved By</div>
        </div>
    </div>

    <script>
        // Optional: Auto-open print dialog on page load
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>