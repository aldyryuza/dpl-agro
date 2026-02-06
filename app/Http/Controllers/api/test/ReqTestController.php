<?php

namespace App\Http\Controllers\api\test;

use App\Http\Controllers\Controller;
use App\Models\Master\Roles;
use App\Models\Master\MasterAplikasi;
use App\Models\Master\RoutingPermission;
use App\Models\Test\ReqTest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class ReqTestController extends Controller
{
    public function getTableName()
    {
        return "req-test";
    }

    public function getData(Request $request)
    {
        $user = JWTAuth::parseToken()->authenticate();

        $roleLogin = strtoupper($request->role_login);
        $idMenu    = $request->id_menu;

        $approve = RoutingPermission::where('menu', $idMenu)
            ->where('users', $user->id)
            ->first();

        $query = ReqTest::query()
            ->with(['acc.users', 'requestor'])

            // === SUPERADMIN → LIHAT SEMUA ===
            ->when($roleLogin === 'SUPERADMIN', function ($q) {
                // tidak perlu filter apa pun
            })

            // === AM → DATA SENDIRI ===
            ->when($roleLogin === 'AM', function ($q) use ($user) {
                $q->where('req_by', $user->id);
            })

            // === APPROVER ===
            ->when(
                in_array($roleLogin, ['RM', 'NSM', 'GM', 'SMD', 'DMD']) && $approve,
                function ($q) use ($approve) {
                    $q->where('current_step_acc', $approve->state);
                }
            )

            // === ROLE TIDAK VALID → DATA KOSONG ===
            ->when(
                !in_array($roleLogin, ['SUPERADMIN', 'AM', 'RM', 'NSM', 'GM', 'SMD', 'DMD']),
                function ($q) {
                    $q->whereRaw('1 = 0');
                }
            );

        return DataTables::of($query)
            ->addIndexColumn()

            ->editColumn('created_at', function ($row) {
                return optional($row->created_at)->format('d/m/Y H:i');
            })

            ->filterColumn('req_test', function ($q, $k) {
                $q->where('req_test.req_test', 'ilike', "%{$k}%");
            })

            ->filterColumn('remarks', function ($q, $k) {
                $q->where('req_test.remarks', 'ilike', "%{$k}%");
            })

            ->filterColumn('status', function ($q, $k) {
                $q->where('req_test.status', 'ilike', "%{$k}%");
            })

            ->filterColumn('requestor.name', function ($q, $k) {
                $q->whereHas('requestor', function ($qr) use ($k) {
                    $qr->where('name', 'ilike', "%{$k}%");
                });
            })

            ->orderColumn('req_test', 'req_test.req_test $1')
            ->orderColumn('created_at', 'req_test.created_at $1')

            ->make(true);
    }



    public function submit(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        // dd($data);
        DB::beginTransaction();
        try {

            $data_insert = $data['id'] == '' ? new ReqTest() : ReqTest::find($data['id']);
            $data_insert->req_by = $data['id_user_req'];
            $data_insert->req_test = $data['req_test'];
            $data_insert->remarks = $data['remarks'];
            $data_insert->status            = 'DRAFT';
            $data_insert->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }
        return response()->json($result);
    }

    public function delete($id)
    {
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            ReqTest::find($id)->delete();
            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }
        return response()->json($result);
    }

    public function delete_all(Request $request)
    {
        $ids = $request->input('ids', []); // langsung ambil array

        // Validasi: pastikan $ids adalah array dan tidak kosong
        if (!is_array($ids) || empty($ids)) {
            return response()->json([
                'is_valid' => false,
                'message' => 'Tidak ada data yang dipilih.'
            ], 400);
        }

        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            // Soft delete: update deleted_at atau kolom custom
            ReqTest::whereIn('id', $ids)->delete();
            // ->update([
            //     'deleted' => now(), // atau 'deleted_at' jika pakai softdelete
            // ]);

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Data berhasil dihapus.';
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = 'Gagal menghapus data: ' . $th->getMessage();
        }

        return response()->json($result);
    }

    public function submitApproval(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;

        DB::beginTransaction();
        try {

            // Ambil routing berdasarkan current state
            $routing = getNextAcc($data['id_menu']);
            // dd($routing);
            if (!$routing) {
                throw new \Exception('Data routing approval tidak ditemukan');
            }

            $req = ReqTest::find($data['id']);
            if (!$req) {
                throw new \Exception('Data request tidak ditemukan');
            }

            /**
             * $routing['current'] = RT_ACCESS_ACC_1
             * $routing['next']    = RT_ACCESS_ACC_2 (atau null kalau terakhir)
             */

            if ($routing['next']) {
                // Cari step setelah NEXT (untuk next_acc)
                $nextRouting = getNextAcc($data['id_menu'], $routing['next']);

                $req->status           = 'ON_PROGRESS';
                $req->current_step_acc = $routing['current'];
                $req->next_acc         = $routing['next'];
            }
            $req->updated_at = now();
            $req->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }
    public function approve(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;

        DB::beginTransaction();
        try {

            // Ambil routing berdasarkan current state
            $routing = getNextAcc($data['id_menu'], $data['current_state_approve']);
            if (!$routing) {
                throw new \Exception('Data routing approval tidak ditemukan');
            }

            $req = ReqTest::find($data['id']);
            if (!$req) {
                throw new \Exception('Data request tidak ditemukan');
            }

            /**
             * $routing['current'] = RT_ACCESS_ACC_1
             * $routing['next']    = RT_ACCESS_ACC_2 (atau null kalau terakhir)
             */

            if ($routing['next']) {
                // Cari step setelah NEXT (untuk next_acc)
                $nextRouting = getNextAcc($data['id_menu'], $routing['next']);

                $req->status           = 'ON_PROGRESS';
                $req->current_step_acc = $routing['next'];
                $req->next_acc         = $nextRouting['next'] ?? null;
            } else {
                // Approval terakhir
                $req->status           = 'APPROVED';
                $req->current_step_acc = $routing['current'];
                $req->next_acc         = null;
            }

            $req->acc_by     = $data['id_user'];
            $req->updated_at = now();
            $req->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function reject(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;

        DB::beginTransaction();
        try {

            $req = ReqTest::find($data['id']);
            if (!$req) {
                throw new \Exception('Data request tidak ditemukan');
            }

            // Ambil posisi sekarang
            $routing = getPrevAcc($data['id_menu'], $req->current_step_acc);
            if (!$routing) {
                throw new \Exception('Routing reject tidak ditemukan');
            }

            /**
             * $routing['current'] = posisi sekarang
             * $routing['prev']    = posisi tujuan reject
             */

            if ($routing['prev']) {
                // Reject ke approval sebelumnya
                $req->current_step_acc = $routing['prev'];
                $req->next_acc         = $routing['current'];
                $req->status           = 'REJECTED';
            } else {
                // Reject dari approval pertama (kembali ke requester)
                $req->current_step_acc = null;
                $req->next_acc         = null;
                $req->status           = 'REJECTED';
            }

            $req->acc_by        = $data['id_user'];
            $req->acc_remarks   = $data['remarks'] ?? null;
            $req->updated_at    = now();
            $req->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }
    public function resetApproval(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;

        DB::beginTransaction();
        try {

            $req = ReqTest::find($data['id']);
            if (!$req) {
                throw new \Exception('Data request tidak ditemukan');
            }
            $req->status            = 'DRAFT';
            $req->next_acc          = null;
            $req->current_step_acc  = null;
            $req->acc_by            = $data['id_user'];
            $req->acc_remarks       = $data['remarks'] ?? null;
            $req->updated_at        = now();
            $req->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }
}
