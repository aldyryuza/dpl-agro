<?php

namespace App\Models\Test;

use App\Models\Master\RoutingPermission;
use App\Models\Master\Users;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class ReqTest extends Model
{
    use Notifiable;
    use SoftDeletes;
    protected $table = 'req_test';

    public function acc()
    {
        return $this->belongsTo(RoutingPermission::class, 'current_step_acc', 'state');
    }
    public function reject()
    {
        return $this->belongsTo(RoutingPermission::class, 'acc_by', 'users');
    }
    public function requestor()
    {
        return $this->belongsTo(Users::class, 'req_by', 'id');
    }
}
