@php
$currentPath = '/' . request()->path();
// dd(whatIdThisMenu($akses ?? null, $currentPath));
@endphp

@if (hasMenuAccess($akses ?? null, $currentPath, 'create'))
{!! generateBreadcrumb() !!}

{{-- id menu --}}
<input type="hidden" name="id_menu" id="id_menu" value="{{ whatIdThisMenu($akses ?? null, $currentPath) }}">
<input type="hidden" name="id_user_req" id="id_user_req" value="{{ session('id') }}">
<input type="hidden" name="id_user_apprv" id="id_user_apprv" value="{{ session('id') }}">

<button type="button" id="btn-show-modal" class="" style="display: none;" data-bs-toggle="modal"
    data-bs-target="#data-modal-karyawan"></button>
<div id="content-modal-form"></div>

<div class="row">
    <div class="col-12">
        <div class="card w-100">
            <div class="card-body pb-0">
                <h4 class="card-title text-uppercase">FORM {{ $data_page['title'] }}</h4>
                <p class="card-subtitle mb-3">Plese fill the form</p>
            </div>
            <div class="card-body border-top">
                <div class="row">
                    <div class="col-sm-12 col-md-6">
                        <div class="mb-3">
                            <input type="text" name="id" id="id" value="{{ $data['id'] ?? null }}" hidden>
                            <label for="req_test" class="form-label">Req Test</label>
                            <input type="text" class="form-control required" id="req_test" error="Req Test"
                                placeholder="Enter req_test" value="{{ $data['req_test'] ?? null }}" />
                        </div>
                    </div>
                    <div class="col-sm-12 col-md-6">
                        <div class="mb-3">
                            <label for="remarks" class="form-label">Remarks</label>
                            <input type="text" class="form-control required" id="remarks" error="Remarks"
                                placeholder="Enter remarks" value="{{ $data['remarks'] ?? null }}" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-3 border-top">
                <div class="text-end">

                    @if ($data_page['action'] == 'add')
                        <button type="button" class="btn btn-primary" onclick="ReqTest.submit()">
                            Save
                        </button>

                    @elseif ($data_page['action'] == 'detail')

                        {{-- STATUS INFO --}}
                        @if ($data->status == 'ON_PROGRESS')
                            <div class="alert alert-info mt-3">
                                <strong>WAITING</strong>
                                Approve BY {{ $data->acc->Users->name ?? 'N/A' }}.
                            </div>
                            <input type="hidden" name="current_state_approve" id="current_state_approve" value="{{ $data['current_step_acc'] }}">

                        @elseif ($data->status == 'APPROVED')
                            <div class="alert alert-success mt-3">
                                <strong>FULL APPROVED !</strong>
                            </div>

                        @elseif ($data->status == 'REJECTED')
                            <div class="alert alert-danger mt-3">
                                <strong>REJECTED</strong>
                                BY {{ $data->reject->Users->name ?? 'N/A' }}.
                            </div>
                            @if ($data->req_by == session('id'))
                            <button type="button" class="btn btn-warning" onclick="ReqTest.submitApproval()">
                                SUBMIT FOR APPROVAL
                            </button>
                            @endif
                        @elseif ($data->status == 'DRAFT' && $data->req_by == session('id'))
                            <button type="button" class="btn btn-warning" onclick="ReqTest.submitApproval()">
                                SUBMIT FOR APPROVAL
                            </button>
                        @endif

                        {{-- BUTTON APPROVE & REJECT --}}
                        @if (
                            $data->status == 'ON_PROGRESS' &&
                            ($data->acc->Users->id ?? null) == session('id')
                        )
                            <button type="button" class="btn btn-success" onclick="ReqTest.approve()">
                                Approve
                            </button>

                            <button type="button" class="btn btn-danger" onclick="ReqTest.reject()">
                                Reject
                            </button>

                            <button type="button" class="btn btn-outline-danger" onclick="ReqTest.resetApproval()">
                                Reset Approval
                            </button>
                        @endif

                    @endif

                    <button type="button"
                        class="btn bg-danger-subtle text-danger ms-6 px-4"
                        onclick="ReqTest.back()">
                        Cancel
                    </button>

                </div>
            </div>

            </div>
        </div>
    </div>
</div>
@else
@include('errors.no_akes')
@endif
