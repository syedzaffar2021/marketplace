namespace App\Controllers;
use App\Models\PettyCashModel;

class PettyCash extends BaseController {
    
    // List all transactions
    public function index() {
        $model = new PettyCashModel();
        $data['transactions'] = $model->orderBy('id', 'DESC')->findAll();
        return view('petty_cash/index', $data);
    }

    // Store the transaction and redirect to print
    public function store() {
        $model = new PettyCashModel();
        
        $data = [
            'voucher_no'       => 'PC-' . time(), // Unique Voucher ID
            'transaction_date' => $this->request->getPost('date'),
            'description'      => $this->request->getPost('description'),
            'type'             => $this->request->getPost('type'),
            'amount'           => $this->request->getPost('amount'),
            'category'         => $this->request->getPost('category'),
        ];

        $id = $model->insert($data);

        // Redirect directly to the print page for this specific ID
        return redirect()->to(base_url("petty-cash/print/$id"));
    }

    // Dedicated Print View
    public function print($id) {
        $model = new PettyCashModel();
        $data['item'] = $model->find($id);

        if (!$data['item']) {
            return redirect()->to('/petty-cash')->with('error', 'Record not found');
        }

        return view('petty_cash/print_voucher', $data);
    }
}