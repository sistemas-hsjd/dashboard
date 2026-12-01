<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Categoria;
use App\Models\Enlace;
use App\Models\Funcionario;
use App\Models\Popup;
use App\Models\UserPortal;
use App\Models\Unidad;
use App\Models\GenServicio;
use App\Models\GenSistema;
use App\Models\Estamento;
use App\Models\GenPlataformaApoyo;
use App\Models\UserSivea;
use App\Models\EstamentoSivea;
use Illuminate\Support\Facades\Auth;
use Freshwork\ChileanBundle\Rut;
use App\Http\Controllers\ApplicationController;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Http;
use Mail;

class DashboardController extends Controller
{

    // public function abrirMsaccess(Request $request)
    // {
    //     if($request->tipo == 'uci'){
    //         return 'es uci';
    //     }elseif($request->tipo == 'uciq'){
    //         return 'es uciq';
    //     }elseif($request->tipo == 'sti'){
    //         return 'es sti';
    //     }
    //     $ip = $this->getClientIP();
    //     $url = 'http://'.$this->getClientIP().':5000/open-access';
    //     $response = Http::get($url);
    //     return response()->json([
    //         'status' => $response->status(),
    //         'mensaje' => $response->body(),
    //     ]);
    // }

    public function abrirMsaccess(Request $request)
    {
        $tipo = $request->input('tipo'); // uci, uciq o sti
        $ipCliente = $this->getClientIP(); // función para detectar IP real del usuario
        $flaskUrl = "http://{$ipCliente}:5000/open-access"; // Flask corre en el puerto 5000

        try {
            // Enviar el tipo al servidor Flask
            $response = Http::post($flaskUrl, [
                'tipo' => $tipo
            ]);

            return response()->json([
                'status' => 'ok',
                'mensaje' => 'Petición enviada al servidor Flask.',
                'respuesta_flask' => $response->json(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'mensaje' => 'No se pudo conectar con el servidor Flask en ' . $flaskUrl,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function getInfo(Request $request){
        $ip = $this->getClientIP();
        $categorias = Categoria::with(['enlaces' => function ($query) {
            $query->where('estado', 1);
        }])->where('estado', 1)->get();

        // In local development, portal links must stay on the Laragon host.
        if (app()->environment('local')) {
            $localPortalUrl = function ($url) {
                if (! is_string($url) || parse_url(trim($url), PHP_URL_HOST) !== '10.4.237.89') {
                    return $url;
                }

                $parts = parse_url(trim($url));

                return request()->getSchemeAndHttpHost().($parts['path'] ?? '/')
                    .(isset($parts['query']) ? '?'.$parts['query'] : '')
                    .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
            };

            foreach ($categorias as $categoria) {
                $categoria->enlace = $localPortalUrl($categoria->enlace);
                foreach ($categoria->enlaces as $enlace) {
                    $enlace->enlace = $localPortalUrl($enlace->enlace);
                }
            }
        }

        return [
            "categorias" => $categorias,
            "ip" => $ip
        ];
    }

    public function getPopups(Request $request){
        return Popup::get();
    }

    public function getPermisoPopUp(Request $request){
       return Popup::where('estado', 1)->first();
    }

    public function getSistemas(Request $request){
        $sistemas = GenSistema::where('id', '!=', 26)->get();
        return $sistemas;
    }

    public function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // En caso de proxies, puede contener múltiples IPs
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }

    public function solicitarCuentas(Request $request){
        
        $data = json_decode($request->input('cuentas'), true);
        validator(['cuentas' => $data], [
            'cuentas' => 'required|array|min:1',
            'cuentas.*.nombre_completo' => 'required|string',
        ])->validate();
        $data = array_map(fn ($cuenta) => array_merge(['email' => '', 'telefono' => ''], $cuenta), $data);
        // $platsistemasaformasApoyo = GenPlataformaApoyo::with('sistema')->get();
        $sistemasIds = json_decode($request->input('sistemas'), true);
        $servicio = GenServicio::with('jefaturas.usuario', 'jefaturas.estamento')->find($request->servicio);
        
        $estamentoFuncionario = Estamento::find($request->estamento);
        $medico = [1, 6, 32, 36, 39, 40, 45, 12];
        $enfermera = [3, 4, 14, 15, 16, 17, 18, 19, 20, 21];
        $matronas = [5];

        $estamento = (int)$request->estamento;
        if (in_array($estamento, $medico)) {
            $tipo = 'MEDICO';
        } elseif (in_array($estamento, $enfermera)) {
            $tipo = 'ENFERMERA';
        } elseif (in_array($estamento, $matronas)) {
            $tipo = 'MATRONA';
        } else {
            $tipo = 'otro';
        }

        //return $tipo;

        // se envia si hay sistemas de apoyo
        $plataformasApoyo = [];
        foreach ($sistemasIds as $key => $value) {
            $plataforma = $this->getSistemaApoyo($value);
            if($plataforma){
                $plataformasApoyo[] = $plataforma;
            }
        }

        if (count($plataformasApoyo) > 0) {
            foreach ($plataformasApoyo as $value) {
                $pos = array_search($value->sistema->id, $sistemasIds);
                if ($pos !== false) {
                    unset($sistemasIds[$pos]);
                }
            }
            // Reindexar un array
            $sistemasIds = array_values($sistemasIds);
            if($this->sendEmailPlataformaApoyo($data, $plataformasApoyo, $estamentoFuncionario, $servicio, $request)!=='ok'){
                return 'error plataformas';
            }
        }
      
        $sistemas = GenSistema::whereIn('id', $sistemasIds)->get();
        $sistemas = $sistemas->pluck('tx_descripcion')->toArray();

        $jefes = [];
        foreach ($servicio->jefaturas as $key => $value) {
            $estamentoDescripcion = mb_strtoupper($value->estamento?->tx_descripcion ?? '', 'UTF-8');
            $estamentoDescripcion = strtr($estamentoDescripcion, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']);
            
            if (str_contains($estamentoDescripcion, strtoupper($tipo))) {
                $jefes[] = $value;
            }
        }

        //return $jefes;

        $email1 = null;
        $email2 = null;
        $nombreJefatura = null;
        $nombreSubrogante = null;
        $user = Auth::user();
        $requiereVisacion = !($user && $user->jefatura()->exists());
        if (!$requiereVisacion) {
                $email1 = config('app.EMAIL_CREAR_CUENTA');
                $mensaje = 'Estimado Paolo, Se ha enviado una notificación para la creación de las siguientes cuentas San Juan autorizado por: ' . Auth::user()->nombre;
        }else{
            if (!$jefes && $servicio->jefaturas->count() === 1) {
                $jefes = [$servicio->jefaturas->first()];
            }
            foreach ($jefes as $jefatura) {
                $email = trim($jefatura->usuario?->email_recuperacion ?? '');
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                if ($jefatura->tipo_jefatura_id == 1) {
                    $email1 = $email;
                    $nombreJefatura = trim($jefatura->usuario?->nombre ?? '') ?: null;
                }

                if ($jefatura->tipo_jefatura_id == 2) {
                    $email2 = $email;
                    $nombreSubrogante = trim($jefatura->usuario?->nombre ?? '') ?: null;
                }
            }
         
            $mensaje = 'Estimado(a), Se ha enviado una notificación para su autorización de cuenta San Juan, para el siguiente funcionario(a), la cual debe ser respondida al siguiente correo elctronico: ' . config('app.EMAIL_CREAR_CUENTA') . ' : ' . $data[0]['nombre_completo'] . ' del servicio de ' . $servicio->tx_descripcion;
        }

        if (!$email1 && $email2) {
            $email1 = $email2;
            $email2 = null;
            $nombreJefatura = $nombreSubrogante;
            $nombreSubrogante = null;
        }
        if (!filter_var($email1, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'No hay un correo válido configurado para la jefatura correspondiente. Contacta a soporte.'], 422);
        }

        foreach ($data as $key => $value) {
            $data[$key]['nombre_unidad'] = $servicio->tx_descripcion;
            $data[$key]['estamento'] = $estamentoFuncionario->tx_descripcion;
            $data[$key]['sistemas'] = implode(",", $sistemas);
            if($request->estamento == 39 || $request->estamento == 45){
                $data[$key]['RUN_tutor'] = $request->RUN_tutor; 
                $data[$key]['inicio_rotacion'] = $request->inicio_rotacion;
                $data[$key]['fin_rotacion'] = $request->fin_rotacion;
            }
        }

        // return $email1;

        $template_path = 'email.email_template';
        Mail::send(['html'=> $template_path ],[
            'data' => $data, 'mensaje' => $mensaje,
            'requiereVisacion' => $requiereVisacion,
            'autorizadoPor' => $requiereVisacion ? null : $user->nombre,
            'nombreJefatura' => $nombreJefatura,
            'nombreSubrogante' => $nombreSubrogante,
        ], function($message) use($email1, $email2, $requiereVisacion, $nombreJefatura, $nombreSubrogante){
            $message->subject($requiereVisacion
                ? 'Visación requerida | Solicitud de cuenta San Juan de Dios'
                : 'Solicitud autorizada | Cuenta San Juan de Dios');
            $correoCuentas = config('app.EMAIL_CREAR_CUENTA');
            if (filter_var($correoCuentas, FILTER_VALIDATE_EMAIL)) {
                $message->replyTo($correoCuentas, 'Gestión de cuentas San Juan de Dios');
            }
            if (!empty($email1) && filter_var($email1, FILTER_VALIDATE_EMAIL)) {
                $message->to($email1, $nombreJefatura ?? 'Gestión de cuentas');
            }
            
            if (!empty($email2) && filter_var($email2, FILTER_VALIDATE_EMAIL)) {
                $message->cc($email2, $nombreSubrogante);
            }
            $message->cc('paolo.vilches@redsalud.gob.cl');
            //$message->from('sistemas.ssmoc@appminsal.cl','Cuenta San Juan');
        });

        return "El correo ha sido enviado";
    }

    public function sendEmailPlataformaApoyo($data, $plataformasApoyo, $estamentoFuncionario, $servicio, $request){

        $email = '';

        foreach ($data as $key => $value) {
            $data[$key]['nombre_unidad'] =  $servicio->tx_descripcion;
            $data[$key]['estamento'] = $estamentoFuncionario->tx_descripcion;

            if ($request->estamento == 39 || $request->estamento == 45) {
                $data[$key]['RUN_tutor'] = $request->RUN_tutor; 
                $data[$key]['inicio_rotacion'] = $request->inicio_rotacion;
                $data[$key]['fin_rotacion'] = $request->fin_rotacion;
            }
        }

        foreach ($plataformasApoyo as $key => $value) {
            $sistema = $value->sistema->tx_descripcion;
            $email = $value->email;
            $mensaje = 'Estimado(a) '.$value->encargado. ' se ha solicitado acceso a la plataforma '.$sistema;

            foreach ($data as $k => $v) {
                $data[$k]['sistema'] = $sistema;
            }

            try {
                $template_path = 'email.email-plataforma';
                Mail::send(['html' => $template_path], ['data' => $data, 'mensaje' => $mensaje], function ($message) use ($email, $sistema) {
                    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $message->to($email, 'User')->subject('Solicitud de acceso a plataforma '.$sistema);
                    }

                    $message->from('sistemas.ssmoc@appminsal.cl', 'Solicitud de acceso a : '.$sistema);
                });
            } catch (\Exception $e) {
                return 'error';
            }
        }

        return 'ok';
    }

    private function getSistemaApoyo($id){
        return $plataformasApoyo = GenPlataformaApoyo::with('sistema')->whereHas('sistema', function($query) use ($id) {
            $query->where('sistema_id', $id);
        })->first();
    }

    private function getSistema($nombre){
        return $plataformasApoyo = GenPlataformaApoyo::whereHas('sistema', function($query) use ($nombre) {
            $query->where('tx_descripcion', $nombre);
        })->first();
    }

    public function getTutor(Request $request){
        if(isset($request->rut)){
            if(Rut::parse($request->rut)->validate()){
                $rut = Rut::parse($request->rut)->format(Rut::FORMAT_WITH_DASH);
                 return UserPortal::with(['tutor'])->where('rut', $rut)->first();
            }
        }
    }

    public function getFuncionarios(Request $request){
        $desarrolladores = Funcionario::with([
        'sistemas'
        ])
        ->whereIn('tipo_id', [1,4,5])
        ->where('estado', 1)
        ->orderBy('id', 'desc')
        ->get();

        $tecnicos = Funcionario::with([
            'sistemas'
        ])
        ->whereIn('tipo_id', [2,3])
        ->where('estado', 1)
        ->orderBy('orden')
        ->get();

        return [
            'desarrolladores' => $desarrolladores,
            'tecnicos' => $tecnicos
        ];
    }

    public function showSistemas(Request $request){
        $aplication = new ApplicationController();
        $ip = $aplication->getClientIP();
        return view('contenido.contenido', compact('ip'));
    }

    public function getMisSistemas(Request $request)
    {
        $user = Auth::user();
        $usuarioConSistemas = UserPortal::with('misSistemas')->find($user->id);

        if (!$usuarioConSistemas) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        $rut = $user->rut;
        $token = $user->token ?? '';

        $sistemas = $usuarioConSistemas->misSistemas->map(function ($sistema) use ($rut, $token) {
            $urlSistema = $sistema->tx_direccion;

            if ($urlSistema) {
                $urlSistema = str_replace('$rUser', $rut, $urlSistema);
                $urlSistema = str_replace('$tokenPortal', $token, $urlSistema);
                $urlSistema = preg_replace("/\r|\n/", "", $urlSistema);
            }
            $sistema->url_final = $urlSistema;
            return $sistema;
        });
    
        if($user->uci===1){
             $nuevo = [
                "id" => 10000000,
                "tx_descripcion" => "Registro Médico UPC adulto",
                "tx_direccion" => "",
                "tx_imagen" => "UPC.jpeg",
                "img" => "UPC.jpeg",
                "nr_orden" => 24,
                "tx_info" => "Access",
                "sistema_local" => 1
            ];
            // Agregar el nuevo sistema a la colección
            $sistemas->push((object) $nuevo);
        }
    
        $defaultSistemas = GenSistema::with('encargado')
        ->whereIn('id', [22, 24, 20, 29, 23, 19, 25, 26, 28])
        ->where('estado', 1)
        ->orderBy('orden', 'asc')
        ->get()
        ->toArray();

        return response()->json([
            'mis_sistemas' => $sistemas,
            'defaultSistemas' => $defaultSistemas,
            'rut' => $rut,
            'token' => $token,
            'user' => $user
        ]);
    }

    public function getDefault(Request $request){
        return $defaultSistemas = GenSistema::whereIn('id', [22,24,20,21,19,25])
        ->get();
    }

    // arrreglar esta funcion para agregar
    private function changePasswordSistemas($request){
        $url_prev = url()->previous();
        if(strpos($url_prev, 'edit') && $request->password){
            $user_comite = UserComite::where('login',$request->rut)->first();
            $user_hosp = UserHospitalizados::where('rut',$request->rut)->first();
            $user_not = UserNotificacion::where('gl_user',$request->rut)->first();
            $user_pab = UserPabellon::where('gl_rut',$request->rut)->first();
            $user_rce = UserRce::where('rut',$request->rut)->first();
           
            if($user_comite){
                $dataRequest = [
                    'password' => $request->password,
                    'pswd' => $request->password,
                ];
                UserComite::updateOrCreate(['login'=> $request->rut], $dataRequest);
            }
    
            if($user_hosp){
                $dataRequest = [
                    'password' => $request->password,
                ];
                UserHospitalizados::updateOrCreate(['rut'=> $request->rut], $dataRequest);
            }
    
            if($user_not){
                $rut = explode("-", $request->rut);
                $dataRequest = [
                    'gl_pass' => $request->password,
                ];
                UserNotificacion::updateOrCreate(['gl_user'=> $request->rut], $dataRequest);
            }
    
            if($user_pab){
                $dataRequest = [
                    'gl_clave' => $request->password,
                ];
                UserPabellon::updateOrCreate(['gl_rut'=> $request->rut], $dataRequest);
            }
    
            if($user_rce){
                $dataRequest = [
                    'password' => $request->password,
                ];
                UserRce::updateOrCreate(['rut'=> $request->rut], $dataRequest);
            }
            $user_comite = UserComite::where('login',$request->rut)->first();
            $user_hosp = UserHospitalizados::where('rut',$request->rut)->first();
            $user_not = UserNotificacion::where('gl_user',$request->rut)->first();
            $user_pab = UserPabellon::where('gl_rut',$request->rut)->first();
            $user_rce = UserRce::where('rut',$request->rut)->first();
        }
    }

    public function getALLEnlaces(Request $request){
        return $enlaces = Enlace::with(['categoria'])->get(); 
    }

    // public function getPopups(Request $request){
    //     return $popups = Popup::where('mostrar_popup', 1)->get(); 
    // }

    public function desactivarSistema(Request $request){
        $sistema = GenSistema::find($request->id);
        if($request->sistema=='No'){
            $sistema->estado = 0;
           
        }else{
            $sistema->estado = 1;
        }
        $sistema->save();
        return 'ok';
    }

    public function actualizarPopup(Request $request)
    {
        Popup::where('id', $request->id)
            ->update([
                'mostrar_popup' => $request->popup,
                'estado' => $request->popup
            ]);

        return response()->json(['ok' => true]);
    }

    public function desactivarEnlaces(Request $request){
        // return $request;
        $enlace = Enlace::with('categoria')->find($request->id);
        if($request->cat=='No'){

            $categoria = $enlace->categoria;
            $categoria->estado = 0;
            $categoria->save();
            Enlace::where('categoria_id', $categoria->id)->update(['estado' => 0]);

        }else{
            $categoria = $enlace->categoria;
            $categoria->estado = 1;
            $categoria->save();

            if($request->enlace=='Sí'){
                $enlace->estado = 1;
                $enlace->save();
            }else{
                $enlace->estado = 0;
                $enlace->save();
            }

        }

        return 'ok';

    }

    public function actualizarCuenta(Request $request)
    {
        $user = UserPortal::where('rut', $request->run)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado.'
            ], 404);
        }

        $userSivea = UserSivea::with(['estamento', 'unidades'])
            ->where('rut', $request->run)
            ->first();

        $mensaje = 'Se ha solicitado la actualización de la cuenta del siguiente usuario.';

        $data = [
            'usuario' => $user,
            'estamento' => 'No disponible',
            'email' => 'No disponible',
            'unidades' => []
        ];

        if ($userSivea) {

            $data['estamento'] = optional($userSivea->estamento)->tx_descripcion ?? 'No disponible';

            $data['email'] = $userSivea->email ?? 'No disponible';

            $data['unidades'] = $userSivea->unidades
                ? $userSivea->unidades->pluck('tx_descripcion')->toArray()
                : [];
        }

        $email = config('app.EMAIL_CREAR_CUENTA');
        $template_path = 'email.email-actualizar-cuenta';

        Mail::send(
            ['html' => $template_path],
            [
                'data' => $data,
                'mensaje' => $mensaje
            ],
            function ($message) use ($email) {

                if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $message->to($email)
                        ->subject('Solicitud de actualización de cuenta San Juan');
                }

                $message->from(
                    'sistemas.ssmoc@appminsal.cl',
                    'Solicitud de actualización de cuenta San Juan'
                );
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Solicitud enviada correctamente.',
            'data' => $data
        ]);
    }
}
