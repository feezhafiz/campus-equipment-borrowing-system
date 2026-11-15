<?php
namespace App\Http\Controllers;
use App\Models\BorrowingRecord;
use App\Http\Requests\BorrowingRecordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
class BorrowingRecordController extends Controller
{
    public function index(Request $request) {
        $student = $request->user()->role === 'Student';
        $records = BorrowingRecord::with('user')->when($student, fn($query) => $query->where('user_id', $request->user()->user_id))->orderByDesc('record_id')->get();
        return view('dashboard', ['student' => $student, 'records' => $records, 'pending' => $records->where('status','Pending')->count()]);
    }
    public function store(BorrowingRecordRequest $request) {
        Gate::authorize('create', BorrowingRecord::class);
        $record = new BorrowingRecord($request->validated());
        $record->user_id = $request->user()->user_id;
        $record->status = 'Pending';
        $record->save();
        return redirect()->route('dashboard')->with('status', 'Request #'.$record->record_id.' submitted successfully. Status: Pending.');
    }
    private function ownPending(Request $request, int $id, bool $lock = false): BorrowingRecord {
        abort_unless($request->user()->role === 'Student', 403);
        $query = BorrowingRecord::where('user_id', $request->user()->user_id)->where('record_id', $id);
        if ($lock) { $query->lockForUpdate(); }
        $record = $query->firstOrFail();
        abort_unless($record->status === 'Pending', 409, 'This request has already been processed and is read-only.');
        return $record;
    }
    public function edit(Request $request, int $record) {
        $record = $this->ownPending($request,$record);
        Gate::authorize('update',$record);
        return view('requests.edit',compact('record'));
    }
    public function update(BorrowingRecordRequest $request, int $record) {
        DB::transaction(function () use ($request,$record) {
            $item = $this->ownPending($request,$record,true);
            Gate::authorize('update',$item);
            $item->update($request->validated());
        });
        return redirect()->route('dashboard')->with('status', 'Request #'.$record.' updated successfully. Status: Pending.');
    }
    public function confirmDelete(Request $request, int $record) {
        $record = $this->ownPending($request,$record);
        Gate::authorize('delete',$record);
        return view('requests.delete',compact('record'));
    }
    public function destroy(Request $request, int $record) {
        DB::transaction(function () use ($request,$record) {
            $item = $this->ownPending($request,$record,true);
            Gate::authorize('delete',$item);
            $item->delete();
        });
        return redirect()->route('dashboard')->with('status', 'Request #'.$record.' deleted successfully.');
    }
    private function reviewable(Request $request,int $id,bool $lock=false): BorrowingRecord {
        abort_unless($request->user()->role === 'Administrator',403);
        $query = BorrowingRecord::where('record_id',$id);
        if ($lock) { $query->lockForUpdate(); }
        $record = $query->firstOrFail();
        abort_unless($record->status === 'Pending',409,'This request has already been processed.');
        Gate::authorize('process',$record);
        return $record;
    }
    public function review(Request $request,int $record) {
        $record=$this->reviewable($request,$record)->load('user');
        return view('requests.review', ['record'=>$record,'errorMessage'=>'']);
    }
    public function process(Request $request,int $record) {
        abort_unless($request->user()->role === 'Administrator',403);
        $data=$request->validate(['decision'=>['required','in:Approved,Rejected'],'version'=>['required','string']]);
        return DB::transaction(function () use ($request,$record,$data) {
            $item=$this->reviewable($request,$record,true);
            if (!hash_equals($item->reviewVersion(),$data['version'])) {
                return response()->view('requests.review',['record'=>$item->load('user'),'errorMessage'=>'The request changed. Review the latest details before deciding.'],409);
            }
            $item->status=$data['decision'];
            $item->save();
            return redirect()->route('dashboard')->with('status','Request #'.$record.' processed successfully. Status: '.$data['decision'].'.');
        });
    }
}
