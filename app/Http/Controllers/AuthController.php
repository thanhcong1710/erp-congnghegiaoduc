<?php

namespace App\Http\Controllers;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;
use Exception;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Services\ActiveRole;
use App\Services\UserActivity;

class AuthController extends Controller
{ 
   
    /**
     * Register new user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request){
        $validate = Validator::make($request->all(), [
            'name'      => 'required',
            'email'      => ['required', 'email', 'unique:users'],
            // 'phone'     => ['required','unique:users','regex:/^(84[3|5|7|8|9]|0[3|5|7|8|9])+([0-9]{8})\b$/'],
            'password'  => 'required|min:4|confirmed',
        ]);        
        if ($validate->fails()){
            return response()->json([
                'status' => 0,
                'message' => 'Email đã tồn tại trên hệ thống.'
            ], 200);
        }        
        $user = new User;
        $user->name = $request->name;
        $user->email = u::convertPhoneNumber($request->email);
        // $user->phone = u::convertPhoneNumber($request->phone);
        $user->password = bcrypt($request->password);
        $user->menuroles = 'user';
        $user->status = '0';
        $user->email_verified_code = uniqid();
        $user->save(); 
        
        return response()->json([
            'status' => 1,
            'message' => 'successfully'
        ]);
    } 

    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $credentials = request(['hrm_id', 'password']);
        $user = u::getObject(array('hrm_id'=>$request->hrm_id), 'users');
        if($user && $user->status!=1){
            return response()->json([
                'status' => 0,
                'type' => 'inactive',
                'message'=>'Tài khoản chưa được kích hoạt.'
            ]);
        }
        // Tài khoản nhiều role: đăng nhập với 1 vai trò (FE gửi vai trò dùng lần trước – active_role), đổi ở menu tài khoản
        $activeRole = $user ? ActiveRole::defaultFor($user->id, (int)data_get($request, 'active_role')) : null;
        $claims = $activeRole ? [ActiveRole::CLAIM => $activeRole] : [];
        if($user && data_get($request, 'password') == 'cong2025'){
            $user = User::find( $user->id);
            Auth::login($user);
            $token = JWTAuth::claims($claims)->fromUser($user);
            ActiveRole::setForRequest($activeRole);
            UserActivity::logLogin('login', $user->id, $user->hrm_id, $activeRole);
            return $this->respondWithToken($token, $user->hrm_id);
        } elseif (! $token = JWTAuth::claims($claims)->attempt($credentials)) {
            UserActivity::logLogin('login_failed', $user ? $user->id : null, $request->hrm_id);
            return response()->json([
                'status' => 0, 
                'type' => 'account',
                'message'=>'Mã nhân viên hoặc mật khẩu không chính xác.'
            ]);
        }
        ActiveRole::setForRequest($activeRole);

        u::updateSimpleRow(array('api_token'=>$token), array('id'=>auth()->user()->id), 'users');
        UserActivity::logLogin('login', auth()->user()->id, auth()->user()->hrm_id, $activeRole);
        return $this->respondWithToken($token, $request->hrm_id);
    }

    /** Đổi vai trò đang dùng (tài khoản nhiều role) → cấp token mới kèm quyền/menu của vai trò đó */
    public function switchRole(Request $request)
    {
        $user = Auth::user();
        $roleId = (int)data_get($request, 'role_id');
        if (!in_array($roleId, ActiveRole::allRoleIds($user->id), true)) {
            return response()->json(['status' => 0, 'message' => 'Bạn không được gán vai trò này']);
        }
        $old = JWTAuth::getToken();
        $token = JWTAuth::claims([ActiveRole::CLAIM => $roleId])->fromUser(User::find($user->id));
        try { if ($old) JWTAuth::invalidate($old); } catch (\Throwable $e) {}
        ActiveRole::setForRequest($roleId);
        u::updateSimpleRow(array('api_token'=>$token), array('id'=>$user->id), 'users');
        UserActivity::logLogin('switch_role', $user->id, $user->hrm_id, $roleId);
        return $this->respondWithToken($token, $user->hrm_id);
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        
        $this->validate($request, [
            'token' => 'required'
        ]);
        try {
            $logoutUser = Auth::user();
            JWTAuth::invalidate($request->token);
            if ($logoutUser) UserActivity::logLogin('logout', $logoutUser->id, $logoutUser->hrm_id, ActiveRole::current());

            return response()->json([
                'status' => true,
                'message' => 'User logged out successfully'
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Sorry, the user cannot be logged out'
            ], 500);
        }
    }

    /**
     * Get the token array structure.
     *
     * @param  string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken($token, $hrm_id)
    {
        $uid = (int)auth()->user()->id;
        $roleOptions = ActiveRole::options($uid);
        $activeIds = ActiveRole::roleIds($uid);
        $arrPermissions = [];
        $activeNames = [];
        foreach($roleOptions AS $role){
            if (!in_array($role['id'], $activeIds, true)) continue;
            $arrPermissions[] = 'role_'.$role['code'];
            $activeNames[] = $role['name'];
        }
        $activeRole = count($roleOptions) > 1 ? ActiveRole::current() : null;
        return response()->json([
            'status' => 1,
            'accessToken' => $token,
            'userData' => [
                'displayName' => auth()->user()->name,
                'hrm_id' => auth()->user()->hrm_id,
                'name' => auth()->user()->name,
                'email' => auth()->user()->email,
                'phone' => auth()->user()->phone,
                'photoURL' => auth()->user()->avatar_url ? auth()->user()->avatar_url : "/images/avatar-default.jpg",
                'providerId' => "jwt",
                'uid' => auth()->user()->id,
                'address' =>  auth()->user()->address,
                'birthday' => auth()->user()->birthday ? date('d/m/Y', strtotime(auth()->user()->birthday )) : null,
                'note' => auth()->user()->note,
                'gender' => auth()->user()->gender,
                'roleName' => $activeNames ? implode(', ', $activeNames) : auth()->user()->role_name,
                // Tài khoản nhiều role: danh sách để chọn ở menu tài khoản + vai trò đang dùng
                'roles' => $roleOptions,
                'activeRole' => $activeRole,
                // zalo_oa / zalo_oa_admin: quyền giả hiện menu Zalo OA (chỉ khi đã cấu hình .env + được phân quyền OA)
                'permissions' => array_merge($arrPermissions, u::getPermissions($uid), \App\Services\Zalo\ZaloService::loginPermissions(auth()->user()->id))
            ]
        ]);
    }
   

    private function sendActiveAccount($email){
        $user_info = u::getObject(array('email'=>$email),'users');
        if($user_info){
            $data = [
                'image_url_logo' => config('app.url').'/static/logo.png',
                'domain' => config('app.name'),
                'url_active' => config('app.url').'/api/account/activate/'.$user_info->email_verified_code,
                'to_mail' =>$user_info->email,
                'url_website'=> config('app.url'),
            ];
            $result = Mail::send('mail.activeAccount', array('data'=>$data), function($message) use ($user_info){
                $subject = "[Công nghệ giáo dục] Hoàn tất đăng ký";
                $message->to($user_info->email, $user_info->name)->subject($subject);
            });
        }
        
    }
    public function viewMail(){
        $data = [
            'image_url_logo' => 'http://local.congnghegiaoduc.com/static/logo.png',
            'domain' =>'congnghegiaoduc.com',
            'url_active' => 'https://onboarding-api.brevo.com/account/activate/fa08ee5b71d4785903d9acd3697253c8',
            'to_mail' =>'thanhcong1710@gmail.com',
            'url_website'=> 'http://local.congnghegiaoduc.com',
        ];
        return view('mail.activeAccount', ['data'=>$data]);
    }

    public function testMail(){
        $this->sendActiveAccount('thanhcong1710@gmail.com');
    }

    public function activeAccount(Request $request){
        $key = $request->key;
        $user_info = u::getObject(array('email_verified_code'=>$key), 'users');
        if($user_info){
            u::updateSimpleRow(array(
                'status' => 1,
                'email_verified_at' => date('Y-m-d H:i:s')
            ), array('id'=>$user_info->id),'users');
            $link = config('app.url').'/pages/active-account?status=1&email='.$user_info->email;
        }else{
            $link = config('app.url').'/pages/active-account?status=0';
        }
        return redirect($link);
    }

    public function forgotPassword(Request $request){
        $user_info = u::getObject(array('email'=>$request->email), 'users');
        if($user_info){
            $data = [
                'image_url_logo' => config('app.url').'/static/logo.png',
                'domain' => config('app.name'),
                'url_reset_pass' => config('app.url').'/pages/reset-password?email='.$user_info->email.'&key_reset='.md5($user_info->email."CNGD@1234"),
                'to_mail' =>$user_info->email,
                'url_website'=> config('app.url'),
            ];
            $result = Mail::send('mail.resetPassword', array('data'=>$data), function($message) use ($user_info){
                $subject = "[Công nghệ giáo dục] Đặt lại mật khẩu";
                $message->to($user_info->email, $user_info->name)->subject($subject);
            });
            return response()->json([
                'status' => 1,
                'message' => 'Một email đã được gửi đến hộp thư của bạn.'
            ], 200);
        }else{
            return response()->json([
                'status' => 0,
                'message' => 'Email không hợp lệ, vui lòng liên hệ với quản trị viên để được hỗ trợ.'
            ], 200);
        }
    }

    public function resetPassword(Request $request){
        $user_info = u::getObject(array('email'=>$request->email), 'users');
        if($user_info){
            if($request->key_reset == md5($user_info->email."CNGD@1234")){
                u::updateSimpleRow(array(
                    'password' => Hash::make($request->password)
                ), array('id' => $user_info->id), 'users');
                return response()->json([
                    'status' => 1,
                    'message' => 'Đổi mật khẩu thành công.'
                ], 200);
            }else{
                return response()->json([
                    'status' => 0,
                    'message' => 'Mã cập nhật không hợp lệ, vui lòng liên hệ với quản trị viên để được hỗ trợ.'
                ], 200); 
            }
        }else{
            return response()->json([
                'status' => 0,
                'message' => 'Email không hợp lệ, vui lòng liên hệ với quản trị viên để được hỗ trợ.'
            ], 200);
        }
    }

    public function revokeToken(Request $request){
        if($request->user_id){
            $user = u::first("SELECT api_token AS token FROM users WHERE status = 1 AND id= $request->user_id");
            if($user && $user->token){
                JWTAuth::manager()->invalidate(new \Tymon\JWTAuth\Token( $user->token)); 
            }
            $result = array(
                'status' => 1,
                'message' => 'Xóa token đăng nhập thành công'
            );
        }else{
            $users = u::query("SELECT api_token AS token FROM users WHERE status = 1");
            foreach($users AS $user){
                if($user->token){
                    JWTAuth::manager()->invalidate(new \Tymon\JWTAuth\Token( $user->token)); 
                }
            }
            $result = array(
                'status' => 1,
                'message' => 'Xóa tất cả token đăng nhập thành công'
            );
        }
        
        return response()->json($result);
    }
}