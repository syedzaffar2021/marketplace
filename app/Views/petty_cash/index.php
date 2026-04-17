<form action="/petty-cash/store" method="post">
    <input type="date" name="date" required>
    <select name="type">
        <option value="credit">Cash In (Credit)</option>
        <option value="debit">Cash Out (Debit)</option>
    </select>
    <input type="number" step="0.01" name="amount" placeholder="Amount" required>
    <input type="text" name="description" placeholder="Description" required>
    <button type="submit">Save & Print Receipt</button>
</form>

<hr>

<table>
    <thead>
        <tr>
            <th>Voucher</th>
            <th>Date</th>
            <th>Type</th>
            <th>Amount</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($transactions as $row): ?>
        <tr>
            <td><?= $row['voucher_no'] ?></td>
            <td><?= $row['transaction_date'] ?></td>
            <td><?= strtoupper($row['type']) ?></td>
            <td><?= $row['amount'] ?></td>
            <td><a href="/petty-cash/print/<?= $row['id'] ?>" target="_blank">Print</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>