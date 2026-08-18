<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysConfig;
use app\model\SysLoginLog;
use app\model\SysUser;
use app\service\AuthService;
use app\service\JwtService;
use think\facade\Cache;
use think\Response;

class Auth extends ApiController
{
    public function captcha(): Response
    {
        $key = md5(uniqid((string) mt_rand(), true));
        $code = (string) random_int(1000, 9999);
        Cache::set('captcha:' . $key, strtolower($code), 300);

        $img = imagecreatetruecolor(100, 36);
        $bg = imagecolorallocate($img, 245, 247, 250);
        $fg = imagecolorallocate($img, 50, 60, 80);
        imagefilledrectangle($img, 0, 0, 100, 36, $bg);
        for ($i = 0; $i < 4; $i++) {
            $line = imagecolorallocate($img, random_int(160, 220), random_int(160, 220), random_int(160, 220));
            imageline($img, random_int(0, 100), random_int(0, 36), random_int(0, 100), random_int(0, 36), $line);
        }
        imagestring($img, 5, 28, 10, $code, $fg);
        ob_start();
        imagepng($img);
        $bin = ob_get_clean();
        imagedestroy($img);

        return $this->success([
            'captchaKey'  => $key,
            'captchaImage'=> 'data:image/png;base64,' . base64_encode((string) $bin),
        ]);
    }

    public function login(): Response
    {
        $username = trim((string) $this->request->post('username', ''));
        $password = (string) $this->request->post('password', '');
        $captcha = strtolower(trim((string) $this->request->post('captcha', '')));
        $captchaKey = (string) $this->request->post('captchaKey', '');

        $captchaEnabled = true;
        $cfg = SysConfig::where('config_key', 'sys.captcha.enabled')->find();
        if ($cfg && strtolower((string) $cfg->config_value) === 'false') {
            $captchaEnabled = false;
        }

        if ($captchaEnabled) {
            $cached = Cache::get('captcha:' . $captchaKey);
            Cache::delete('captcha:' . $captchaKey);
            if (!$cached || $captcha === '' || $cached !== $captcha) {
                $this->writeLoginLog($username, 0, '验证码错误');
                return $this->error('验证码错误');
            }
        }

        if ($username === '' || $password === '') {
            return $this->error('请输入账号和密码');
        }

        $user = SysUser::where('username', $username)->find();
        if (!$user || !password_verify($password, (string) $user->password)) {
            $this->writeLoginLog($username, 0, '账号或密码错误');
            return $this->error('账号或密码错误');
        }
        if ((int) $user->status !== 1) {
            $this->writeLoginLog($username, 0, '账号已禁用');
            return $this->error('账号已禁用');
        }

        $token = JwtService::encode([
            'uid'      => (int) $user->id,
            'username' => (string) $user->username,
        ]);

        $user->save([
            'login_ip'   => $this->request->ip(),
            'login_time' => date('Y-m-d H:i:s'),
        ]);

        $this->writeLoginLog($username, 1, '登录成功');

        return $this->success([
            'token' => $token,
            'expire'=> (int) config('jwt.ttl'),
        ], '登录成功');
    }

    public function info(): Response
    {
        /** @var SysUser $user */
        $user = $this->request->user;
        return $this->success(AuthService::buildUserInfo($user));
    }

    public function logout(): Response
    {
        return $this->success(null, '已退出');
    }

    public function profile(): Response
    {
        /** @var SysUser $user */
        $user = $this->request->user;
        $data = $this->request->only(['nickname', 'email', 'mobile', 'sex', 'avatar', 'remark']);
        $user->save($data);
        return $this->success($user->refresh()->toArray(), '保存成功');
    }

    public function password(): Response
    {
        /** @var SysUser $user */
        $user = SysUser::find($this->userId());
        $old = (string) $this->request->post('oldPassword', '');
        $new = (string) $this->request->post('newPassword', '');
        if (strlen($new) < 6) {
            return $this->error('新密码至少 6 位');
        }
        if (!password_verify($old, (string) $user->password)) {
            return $this->error('原密码不正确');
        }
        $user->save(['password' => password_hash($new, PASSWORD_BCRYPT)]);
        return $this->success(null, '密码已修改');
    }

    private function writeLoginLog(string $username, int $status, string $msg): void
    {
        $ua = (string) $this->request->header('user-agent', '');
        SysLoginLog::create([
            'username' => $username,
            'ip'       => $this->request->ip(),
            'location' => '',
            'browser'  => mb_substr($ua, 0, 120),
            'os'       => '',
            'status'   => $status,
            'msg'      => $msg,
        ]);
    }
}
