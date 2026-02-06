<?php

namespace App\Http\Controllers\web\test;

use App\Exports\AplikasiExport;
use App\Http\Controllers\Controller;
use App\Models\Master\MasterAplikasi;
use App\Models\Test\ReqTest;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReqTestController extends Controller
{

    public $akses_menu = [];


    public function getHeaderCss()
    {
        return array(
            'js-1' => asset('assets/js/controllers/reqtest.js'),
        );
    }

    public function getTitleParent()
    {
        return "Req Test";
    }

    public function getTableName()
    {
        return "";
    }

    public function index()
    {
        $this->akses_menu = json_decode(session('akses_menu'));
        // dd($this->akses_menu);
        $data['akses'] = $this->akses_menu;

        $data['data'] = [];
        $data['data_page'] = [
            'title' => 'Req Test',
        ];
        $view = view('web.req-test.index', $data);
        $put['title_content'] = 'Req Test';
        $put['title_top'] = 'Req Test';
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();
        return view('web.template.main', $put);
    }
    public function create()
    {
        $this->akses_menu = json_decode(session('akses_menu'));
        // dd($this->akses_menu);
        $data['akses'] = $this->akses_menu;
        $data['data'] = [];
        $data['data_page'] = [
            'title' => 'Req Test Add',
            'action' => 'add',
        ];
        $view = view('web.req-test.form.form', $data);
        $put['title_content'] = 'Req Test';
        $put['title_top'] = 'Req Test';
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();
        return view('web.template.main', $put);
    }
    public function edit($id)
    {
        $this->akses_menu = json_decode(session('akses_menu'));
        // dd($this->akses_menu);
        $data['akses'] = $this->akses_menu;
        $data['data'] = ReqTest::find($id);
        $data['data_page'] = [
            'title' => 'Req Test Edit',
            'action' => 'edit',
        ];
        $view = view('web.req-test.form.form', $data);
        $put['title_content'] = 'Req Test';
        $put['title_top'] = 'Req Test';
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();
        return view('web.template.main', $put);
    }
    public function detail($id)
    {
        $this->akses_menu = json_decode(session('akses_menu'));
        // dd($this->akses_menu);
        $data['akses'] = $this->akses_menu;

        $data['data'] = ReqTest::with(['acc.Users', 'reject.Users'])->find($id);
        $data['data_page'] = [
            'title' => 'Req Test Detail',
            'action' => 'detail',
        ];
        $view = view('web.req-test.form.form', $data);
        $put['title_content'] = 'Req Test';
        $put['title_top'] = 'Req Test';
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();
        return view('web.template.main', $put);
    }

    public function export(Request $request)
    {
        $format = $request->query('format', 'xlsx');
        if (!in_array($format, ['xlsx', 'csv'])) {
            return response('Format tidak valid.', 400);
        }

        $export = new AplikasiExport();
        $fileName = 'aplikasi_' . now()->format('Ymd_His') . '.' . $format;

        return Excel::download($export, $fileName);
    }
}
