<table class="table table-x mb-0">
  <tbody>
    <tr><td>Opening cash</td><td class="text-end">৳{{ number_format($session->opening_cash, 2) }}</td></tr>
    <tr><td>+ Cash sales</td><td class="text-end">৳{{ number_format($summary['cash_sales'], 2) }}</td></tr>
    <tr><td>− Cash refunds (sales returns)</td><td class="text-end">৳{{ number_format($summary['cash_refunds'], 2) }}</td></tr>
    <tr><td>− Cash expenses</td><td class="text-end">৳{{ number_format($summary['cash_expenses'], 2) }}</td></tr>
    <tr><td>− Cash paid to suppliers</td><td class="text-end">৳{{ number_format($summary['cash_supplier_payments'] ?? 0, 2) }}</td></tr>
    <tr><th>Expected cash in drawer</th><th class="text-end">৳{{ number_format($summary['expected_cash'], 2) }}</th></tr>
  </tbody>
</table>
