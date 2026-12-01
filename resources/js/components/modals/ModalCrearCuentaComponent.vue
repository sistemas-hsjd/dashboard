<template>
     <!-- sample modal content -->
    <div id="modalCrearCuenta" ref="modalCrearCuenta" class="modal fade hospital-account" tabindex="-1" aria-labelledby="modalCrearCuentaLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="account-brand">
                        <img :src="'/assets/images/small/logo.jpg'" alt="Hospital San Juan de Dios" class="account-logo" width="60" height="60">
                        <div>
                            <p class="account-institution">Hospital San Juan de Dios</p>
                            <h1 class="modal-title" id="modalCrearCuentaLabel">Solicitud de cuenta y accesos</h1>
                            <p class="account-department">Unidad de Transformación Digital</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar solicitud"></button>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row d-flex justify-content-center">
                            <div class="col-md-10">
                                <div class="account-intro">
                                    <span class="account-eyebrow">Portal de funcionarios</span>
                                    <h2>Acceso a los sistemas del hospital</h2>
                                    <p>Busca al funcionario por su RUN, verifica sus datos y selecciona los accesos que necesita para sus funciones.</p>
                                </div>
                                <!-- <div v-if="mensaje=='registrado' || mensaje=='rut falso'" class="alert alert-danger alert-dismissible alert-label-icon label-arrow fade show" role="alert">
                                    <template v-if="mensaje=='registrado'">
                                        <i class="mdi mdi-block-helper label-icon"></i><strong>Usuario Registrado</strong> -  El usuario ya se encuentra registrado
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </template>
                                    <template v-if="mensaje=='rut falso'">
                                        <i class="mdi mdi-block-helper label-icon"></i><strong>Rut Inválido</strong> - ¡El RUN ingresado es incorrecto!
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </template>
                                </div> -->
                                <div v-if="mensaje=='registrado' || mensaje=='rut falso' || mensaje=='actualizar cuenta'" 
                                    class="alert account-notice" 
                                    role="alert">

                                    <div class="account-notice-message">
                                        <template v-if="mensaje=='registrado'">
                                            <i class="mdi mdi-block-helper" aria-hidden="true"></i>
                                            <span>
                                                <strong>Usuario Registrado</strong> - El usuario ya se encuentra registrado
                                            </span>
                                        </template>

                                        <template v-if="mensaje=='rut falso'">
                                            <i class="mdi mdi-block-helper" aria-hidden="true"></i>
                                            <span>
                                                <strong>Rut Inválido</strong> - ¡El RUN ingresado es incorrecto!
                                            </span>
                                        </template>

                                        <template v-if="mensaje=='actualizar cuenta'">
                                            <i class="mdi mdi-account-edit" aria-hidden="true"></i>
                                            <span>
                                                <strong>Cuenta existente</strong> - El usuario ya posee una cuenta, puede actualizar sus datos.
                                            </span>
                                        </template>
                                    </div>

                                    <div class="account-notice-actions">

                                          <button
                                            v-if="mensaje !== 'rut falso' && !estadoActualizacionLoder"
                                            type="button"
                                            class="btn btn-primary btn-sm"
                                            @click="actualizarCuenta()">
                                            <i class="mdi mdi-account-edit"></i>
                                            SOLICITAR ACTUALIZACIÓN DE CUENTA
                                        </button>

                                        <button
                                            v-else-if="mensaje !== 'rut falso'"
                                            type="button"
                                            class="btn btn-primary btn-sm"
                                            disabled>
                                            <i class="bx bx-loader-alt bx-spin me-1"></i>
                                            Enviando solicitud...
                                        </button>

                                        <button type="button" 
                                                class="btn-close btn-close-white"
                                                @click="mensaje = ''"
                                                aria-label="Cerrar aviso">
                                        </button>

                                    </div>

                                </div>

                                <div v-if="estadoActualizacion">
                                    <div class="alert alert-success alert-top-border alert-dismissible fade show" role="alert">
                                        <i class="mdi mdi-check-all me-3 align-middle text-success"></i><strong>Solicitud enviada</strong> - Su solicitud de actualización de cuenta fue enviada correctamente
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                </div>

                                <div v-if="authenticated">
                                    <div v-if="!estadoSolicitud" class="alert alert-info alert-top-border alert-dismissible fade show mb-0 mb-3" role="alert">
                                        <i class="mdi mdi-alert-circle-outline text-info align-middle me-3"></i>
                                        <strong>Importante</strong> - 
                                        Para las cuentas de <strong>San Juan de Dios y Plataformas de Apoyo</strong>,
                                        es fundamental que cada solicitud corresponda a un solo estamento
                                    </div>
                                </div>

                                <div v-if="estadoSolicitud" class="alert alert-success alert-top-border alert-dismissible fade show" role="alert">
                                    <i class="mdi mdi-check-all me-3 align-middle text-success"></i><strong>Solicitud enviada</strong> - Su solicitud fue enviada correctamente, se notificará por email al Jefe de la unidad solicitante.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                              
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row account-search">
                                            <div class="col-lg-6 mb-2">
                                                <label for="run" class="form-label">Buscar funcionario por RUN</label>
                                                <div class="d-flex">
                                                    <input v-model="run" class="form-control" type="text" id="run" placeholder="Ej. 12345678-9" @input="validarRutEnTiempoReal($event)" @keydown.enter.prevent="getPersona()" aria-describedby="account-run-help">
                                                    <button class="btn btn-primary ms-2" type="button" @click="getPersona()"><i class="bx bx-search-alt align-middle me-1" aria-hidden="true"></i> Buscar</button>
                                                </div>
                                                <p id="account-run-help" class="account-help">Ingresa el RUN sin puntos y con dígito verificador.</p>
                                                 <span v-if="errors[`run`]" class="mensaje-error">
                                                    El RUN es obligatorio.
                                                 </span>
                                            </div>
                                        </div>

                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <div class="card border border-primary">
                                                            <div class="card-header bg-transparent border-primary header-card-cuenta d-flex justify-content-between">
                                                                <div><h3 class="my-0 text-primary"><i class="mdi mdi-account-outline me-2" aria-hidden="true"></i>Datos del funcionario</h3><p class="account-section-help">Verifica la identidad y completa los datos de contacto.</p></div>
                                                                <!-- <a v-if="btnAddDel" class="btn btn-outline-secondary btn-sm" title="Añadir Fila" @click="addUser()"><i class="fas fa-plus" title="Agregar"></i></a> -->
                                                            </div>
                                                            <div class="card-body">
                                                                <div class="row" v-for="(user, index) in usuarios" :key="index">
                                                                        <div class="col-md-2">
                                                                            <label :for="`run_${index}`" class="form-label">RUN</label>
                                                                            <input v-model="user.run" class="form-control form-control-sm" type="text" :id="`run_${index}`" readonly>
                                                                            <span v-if="errors[`run_${index}`]" class="mensaje-error">
                                                                                El RUN es obligatorio.
                                                                            </span>
                                                                        </div>
                                                                        <div class="col-md-4">
                                                                            <label for="example-text-input" class="form-label">Nombre Completo</label>
                                                                            <input v-model="user.nombre_completo" class="form-control form-control-sm" type="text" :id="`nombre_completo_${index}`" readonly>
                                                                            <span v-if="errors[`nombre_completo_${index}`]" class="mensaje-error">
                                                                                El nombre es obligatorio.
                                                                            </span>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <label for="example-text-input" class="form-label">Email</label>
                                                                            <input v-model="user.email" type="email" class="form-control form-control-sm"  :id="`email_${index}`">
                                                                            <span v-if="errors[`email_${index}`]" class="mensaje-error">
                                                                                El email es obligatorio.
                                                                            </span>
                                                                        </div>
                                                                        <div class="col-md-2">
                                                                            <label for="example-text-input" class="form-label">Teléfono</label>
                                                                            <input v-model="user.telefono" class="form-control form-control-sm" type="text" :id="`telefono_${index}`">
                                                                            <span v-if="errors[`telefono_${index}`]" class="mensaje-error">
                                                                                El teléfono es obligatorio.
                                                                            </span>
                                                                        </div>
                                                                        <div class="col-md-1 btn_eliminar_user">
                                                                            <button v-if="btnAddDel" type="button" class="btn-sm btn-soft-danger waves-effect waves-light" @click="removeParam(index)"><i class="mdi mdi-trash-can d-block font-size-14"></i></button>
                                                                        </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- end row -->

                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <div class="card border border-primary">
                                                            <div class="card-header bg-transparent border-primary header-card-cuenta">
                                                                <div><h3 class="my-0 text-primary"><i class="mdi mdi-shield-account-outline me-2" aria-hidden="true"></i>Unidad y accesos solicitados</h3><p class="account-section-help">Indica el servicio, el estamento y los sistemas requeridos.</p></div>
                                                            </div>
                                                            <div class="card-body">
                                                                <div class="row mb-3">
                                                                    <div class="col-md-6">
                                                                        <label for="example-text-input" class="form-label">Servicio</label>
                                                                        <v-select v-model="servicio" :reduce="unidad => unidad.id" :options="servicios" label="tx_descripcion" id="unidad_id" placeholder="Seleccione..."></v-select>
                                                                        <span v-if="errors[`servicio`]" class="mensaje-error">
                                                                            El Servicio es obligatorio.
                                                                        </span>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label for="example-text-input" class="form-label">Estamento</label>
                                                                        <v-select v-model="estamento" :reduce="estamento => estamento.id" :options="estamentos" label="tx_descripcion" id="estamento_id" placeholder="Seleccione..." @update:model-value="selectedEstamento"></v-select>
                                                                         <span v-if="errors[`estamento`]" class="mensaje-error">
                                                                            El Estamento es obligatorio.
                                                                        </span>
                                                                    </div>
                                                                </div>

                                                                <!-- end row -->
                                                                <div class="row" v-if="estamento==39 || estamento==45">
                                                                    <div class="col-md-4">
                                                                        <label for="example-text-input" class="form-label">RUN Tutor</label>
                                                                        <input v-model="RUN_tutor" class="form-control form-control-sm" type="text" id="RUN_tutor" @input="validarRutEnTiempoReal($event)" @change="getTutor($event)">
                                                                        <span v-if="errors[`RUN_tutor`]" class="mensaje-error">
                                                                            El RUN Tutor es obligatorio.
                                                                        </span>
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <div class="mb-3">
                                                                            <label class="form-label">Inicio Rotación</label>
                                                                            <input v-model="inicio_rotacion" type="date" class="form-control form-control-sm" id="datepicker-basic">
                                                                            <span v-if="errors[`inicio_rotacion`]" class="mensaje-error">
                                                                                El Inicio rotación es obligatorio.
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <div class="mb-3">
                                                                            <label class="form-label">Término Rotación</label>
                                                                            <input v-model="fin_rotacion" type="date" class="form-control form-control-sm" id="datepicker-basic">
                                                                            <span v-if="errors[`fin_rotacion`]" class="mensaje-error">
                                                                                El Fin rotación es obligatorio.
                                                                            </span>
                                                                            <span v-if="errors[`fin_rotacion_menor`]" class="mensaje-error">
                                                                                El Fin rotación no puede ser menor al inicio.
                                                                            </span>
                                                                            
                                                                        </div>
                                                                    </div>                                                                
                                                                </div>

                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <label for="example-text-input" class="form-label">Sistemas</label>
                                                                        <v-select multiple v-model="sistemasSolicitados" :reduce="sistema => sistema.id" :options="sistemas" label="tx_descripcion" id="sistema_users" placeholder="Seleccione..."></v-select>
                                                                        <span v-if="errors[`sistemasSolicitados`]" class="mensaje-error">
                                                                            Los Sistemas solicitados es obligatorio.
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                                <!-- end row -->
                                                            </div>
                                                            <!-- end card-body -->
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- end row -->
                                        <div class="account-actions">
                                            <p><i class="mdi mdi-lock-outline me-1" aria-hidden="true"></i>La solicitud será revisada según el servicio y los accesos seleccionados.</p>
                                            <button type="button" class="btn btn-primary account-submit" :disabled="estadoRegistro" :aria-busy="estadoRegistro" @click="solicitarCuenta()">
                                                <i v-if="estadoRegistro" class="bx bx-hourglass bx-spin me-2" aria-hidden="true"></i>
                                                {{ estadoRegistro ? 'Enviando solicitud…' : 'Enviar solicitud de cuenta' }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- end col -->
                        </div>
                    </div>
                </div>
                <!-- <div class="modal-footer">
                    <button type="button" class="btn btn-secondary waves-effect" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary waves-effect waves-light">Crear Cuenta</button>
                </div> -->
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->
</template>
<script>
import vSelect from "vue-select";
import "vue-select/dist/vue-select.css";
import flatpickr from "flatpickr";
import "flatpickr/dist/flatpickr.min.css";
import { Spanish } from "flatpickr/dist/l10n/es.js";
import toastr from 'toastr';
import 'toastr/build/toastr.min.css';
export default {
    components:{
        flatpickr,
         vSelect
    },
  data() {
    return {
        estadoActualizacionLoder:false,
        estadoActualizacion:false,
        estadoRegistro:false,
        authenticated:'',
        errors:{},
        run:'',
        servicios:[],
        estamentos:[],
        sistemas:[],
        sistemasSolicitados:[],
        estamento:'',
        servicio:'',
        RUN_tutor:'',
        inicio_rotacion:'',
        fin_rotacion:'',
        usuarios: [
            {
                run: '',
                fc_nacimiento: '',
                nombre_completo:'',
                telefono: '',
                email:''
            }
        ],
        telefono:'',
        email:'',
        user:[],
        jefatura:[],
        btnAddDel:false,
        estadoSolicitud: false,
        mensaje:''
    };
  },
  methods: {
    addUser(){
        if(this.usuarios.length<10){
            this.usuarios.push({
                run: '',
                fc_nacimiento: '',
                nombre_completo:'',
                telefono: '',
                email:''  
            });
        }
    },
    removeParam(index) {
        if(this.usuarios.length>1){
            this.usuarios.splice(index, 1);
        }
    },
    actualizarCuenta(){
        this.estadoActualizacionLoder = true
       axios.post('api/actualizar-cuenta', { run: this.run })
        .then(response => {
            console.log(response.data);
            if (response.data.success) {
                this.estadoActualizacionLoder = false;
                this.estadoActualizacion = true;
                // this.mensaje = 'Se envío la solicitud de actualización de cuenta correctamente.';
            } else {
                console.error('Error al actualizar la cuenta:', response.data.message);
            }
        
        })
        .catch(error => {
            console.error('Error: ', error);
        });

    },
    getInfo(){
        axios.post('api/data-inicial')
        .then(response => {
            console.log(response.data);
            const { estamentos, servicios, sistemas } = response.data
            this.servicios = servicios
            this.estamentos = estamentos
            this.sistemas = sistemas
        })
        .catch(error => {
            console.error('Error: ', error);
        });
    },
    getPersona() {
        this.mensaje = '';
        // Limpiar RUN
        let rutLimpio = this.run
            .replace(/[^0-9kK]/g, '')
            .toUpperCase()
            .substring(0, 9);

        // Formatear correctamente
        if (rutLimpio.length > 1) {
            let cuerpo = rutLimpio.slice(0, -1);
            let dv = rutLimpio.slice(-1);

            this.run = `${cuerpo}-${dv}`;
        } else {
            this.run = rutLimpio;
        }

        var data = new FormData();
        data.append('run', this.run);
        axios.post('api/get-persona', data)
        .then(response => {
            console.log('desde persona', response.data);
            const persona = response.data;
            if (response.data.mensaje !== 'no hay rut' && response.data.mensaje !== 'usuario registrado' && response.data.mensaje !== 'rut falso') {
                if (this.jefatura) {
                  
                    const existe = this.usuarios.some(u => u.run === persona.run);
                    if (!existe) {
                        const indexToFill = this.usuarios.findIndex(u => !u.run);
                        if (indexToFill !== -1) {
                            this.usuarios[indexToFill] = {
                                run: persona.run || '',
                                fc_nacimiento: persona.fc_nacimiento || '',
                                nombre_completo: persona.nombre_completo || '',
                                telefono: persona.telefono || '',
                                email: persona.email || ''
                            };
                        } else {
                            this.usuarios.push({
                                run: persona.run || '',
                                fc_nacimiento: persona.fc_nacimiento || '',
                                nombre_completo: persona.nombre_completo || '',
                                telefono: persona.telefono || '',
                                email: persona.email || ''
                            });
                        }
                    } else {
                        console.warn(`La persona con RUN ${persona.run} ya está en la lista.`);
                    }
                } else {
                    this.mapearParametros(response.data);
                }

                this.run = '';

            } else if (response.data.mensaje == 'usuario registrado') {
                console.log(response.data.email);
                this.mensaje = 'registrado';
                if(response.data.email){
                    console.log('El usuario ya posee una cuenta, tiene email.');
                }else{
                    console.log('El usuario ya posee una cuenta, pero no tiene email.');
                }

            } else if (response.data.mensaje == 'rut falso') {
                this.mensaje = 'rut falso';
            }

        })
        .catch(error => {
            console.error('Error: ', error);
        });
    },
    mapearParametros(respuesta) {
        let datos = Array.isArray(respuesta) ? respuesta : [respuesta];
        this.usuarios = datos.map(item => ({
            run: item.run || '',
            fc_nacimiento: item.fc_nacimiento || '',
            nombre_completo: item.nombre_completo || '', 
            email: item.email || '',
            telefono: item.telefono || ''
        }));
    },
    selectedEstamento(value){
        this.RUN_tutor = ''
        this.inicio_rotacion = ''
        this.fin_rotacion = ''
    },
    solicitarCuenta(){
        if (this.estadoRegistro) return;
        if(this.validarErrores()){
            this.estadoRegistro = true
            var data = new FormData()
            data.append('cuentas', JSON.stringify(this.usuarios))
            data.append('sistemas', JSON.stringify(this.sistemasSolicitados))
            data.append('run', this.run)
            data.append('estamento', this.estamento)
            data.append('servicio', this.servicio)
            if(this.estamento==39 || this.estamento==45){
                data.append('RUN_tutor', this.RUN_tutor)
                data.append('inicio_rotacion', this.inicio_rotacion) 
                data.append('fin_rotacion', this.fin_rotacion) 
            }
            Promise.resolve().then(async () => {
                if (!this.authenticated) {
                    // A public form can outlive its anonymous Laravel session.
                    const { data: session } = await axios.get('/session/csrf-token', {
                        headers: { Accept: 'application/json' },
                    });
                    if (session.authenticated) {
                        toastr.warning('Se inició sesión en otra pestaña. Recarga la página para actualizar el formulario.', 'Sesión actualizada', { escapeHtml: true });
                        return null;
                    }
                    return axios.post('/api/solicitar-cuenta', data, {
                        headers: { 'X-CSRF-TOKEN': session.token },
                    });
                }
                return axios.post('/api/solicitar-cuenta', data);
            })
            .then(response => {
                if (!response) return;
                if(response.data=='El correo ha sido enviado'){
                    this.estadoSolicitud = true
                    this.borrarForm()
                    toastr.success('La solicitud de cuenta fue enviada correctamente.', 'Solicitud enviada', { escapeHtml: true });
                } else {
                    toastr.error('No se pudo confirmar el envío de la solicitud.', 'Solicitud de cuenta', { escapeHtml: true });
                }
            })
            .catch(error => {
                if (error.response?.status === 419) {
                    toastr.warning('La sesión del formulario ha expirado. Recarga la página antes de volver a solicitar la cuenta.', 'Sesión expirada', { escapeHtml: true, timeOut: 10000 });
                } else {
                    const erroresValidacion = error.response?.status === 422
                        ? Object.values(error.response.data.errors || {}).flat()
                        : [];
                    const mensaje = error.response?.status === 422 || error.response?.status === 502
                        ? erroresValidacion.join(' ') || error.response.data.message || 'No se pudo completar la solicitud.'
                        : 'No se pudo completar la solicitud. Intenta nuevamente.';
                    toastr.error(mensaje, 'Solicitud de cuenta', { escapeHtml: true, timeOut: 10000 });
                    if (!error.response || error.response.status >= 500) {
                        console.error('Error al solicitar cuenta:', error);
                    }
                }
            })
            .finally(() => {
                this.estadoRegistro = false
            });
        }
    },
    getTutor(input){
        var rut = input.srcElement.value;
        if(rut.length>=9 && rut.length<=10){
            var data = new FormData()
            data.append('rut', rut)
            axios.post('api/get-tutor', data)
            .then(response => {
                // console.log(response.data.length)
                if(response.data.length==0){
                    this.RUN_tutor = ''
                }
            })
            .catch(error => {
                console.error('Error: ', error);
            });
        }
    },
    borrarForm(){
        this.errors = {}
        this.run = ''
        this.usuarios = [
            {
                run: '',
                fc_nacimiento: '',
                nombre_completo: '',
                telefono: '',
                email: ''
            }
        ];
        this.estamento='',
        this.servicio='',
        this.RUN_tutor = ''
        this.inicio_rotacion = ''
        this.fin_rotacion = ''
        this.sistemasSolicitados = [],
        this.mensaje = ''
        this.estadoActualizacion = false;
      this.estadoActualizacionLoder = false;
    },
    changeEstado(){
        this.estadoSolicitud = false
    },
    reiniciarModal(){
        this.changeEstado()
        this.borrarForm()
    },
    validarErrores(){
        let validate = true
        this.errors = {}

        this.usuarios.forEach((val, index) => {
            if (val.run?.trim() === '') {
                this.errors[`run_${index}`] = true;
            }

            if (val.nombre_completo?.trim() === '') {
                this.errors[`nombre_completo_${index}`] = true;
            }
                
            if (val.telefono?.trim() === '') {
                this.errors[`telefono_${index}`] = true;
            }
            
            if (val.email?.trim() === '' || val.email==null) {
                this.errors[`email_${index}`] = true;
            }
       
        });

        if (!this.estamento) {
            this.errors[`estamento`] = true;
        }

        if (!this.servicio) {
            this.errors[`servicio`] = true;
        }

        if(this.sistemasSolicitados.length==0){
            this.errors[`sistemasSolicitados`] = true;
        }

         if(this.estamento==39 || this.estamento==45){
            if (!this.RUN_tutor) {
                this.errors[`RUN_tutor`] = true;
            }
            if (!this.inicio_rotacion) {
                this.errors[`inicio_rotacion`] = true;
            }
            if (!this.fin_rotacion) {
                this.errors[`fin_rotacion`] = true;
            }

            if (this.inicio_rotacion && this.fin_rotacion) {
                const inicio = new Date(this.inicio_rotacion);
                const fin = new Date(this.fin_rotacion);

                if (inicio > fin) {
                    this.errors['fin_rotacion_menor'] = true;
                }
            }
         }
       
        const numeroDeErrores = Object.keys(this.errors).length;
        console.log(numeroDeErrores)
        if(numeroDeErrores>0){
            validate = false
        }
        return validate
    },
    getAuthUser(){
        axios.post('data-auth')
        .then(response => {
            console.log(response.data);
            const { user, jefatura, authenticated } = response.data

            this.authenticated = authenticated
            this.jefatura = jefatura
            console.log(this.jefatura)
            this.user = user

            if(jefatura){
                this.btnAddDel = true
            }

        })
        .catch(error => {
            console.error('Error: ', error);
        });
    },
    validarRutEnTiempoReal(event) {

        const input = document.getElementById(event.target.id);

        input.addEventListener('input', function (e) {

            // Limpiar caracteres inválidos
            let rut = e.target.value.replace(/[^0-9kK]/g, '').toUpperCase();

            // Máximo permitido:
            // 8 números + 1 dígito verificador
            rut = rut.substring(0, 9);

            // Si tiene más de 1 carácter
            if (rut.length > 1) {

                // Último carácter = DV
                let dv = rut.slice(-1);

                // Todo lo anterior = cuerpo
                let cuerpo = rut.slice(0, -1);

                // Máximo 8 dígitos en el cuerpo
                cuerpo = cuerpo.substring(0, 8);

                e.target.value = `${cuerpo}-${dv}`;

            } else {

                e.target.value = rut;
            }
        });
    }
  },
  mounted() {
    this.$refs.modalCrearCuenta.addEventListener('hidden.bs.modal', this.reiniciarModal)
    this.getInfo()
    this.getAuthUser()
  },
  beforeUnmount() {
    this.$refs.modalCrearCuenta.removeEventListener('hidden.bs.modal', this.reiniciarModal)
  }
};
</script>
<style scoped>
.hospital-account { --account-blue: #16566c; --account-teal: #11758a; --account-ink: #203746; --account-muted: #596e7b; }
.hospital-account .modal-content { background: #f2f5f8; color: var(--account-ink); font-family: Arial, Helvetica, sans-serif; }
.hospital-account .modal-header { padding: 12px 5%; background: #fff; border-bottom: 3px solid var(--account-teal); gap: 12px; }
.account-brand { display: flex; align-items: center; gap: 10px; }
.account-logo { width: 42px; height: 42px; object-fit: contain; flex-shrink: 0; background: #fff; }
.account-institution { margin: 0 0 3px; color: var(--account-blue); font-size: 12px; font-weight: 700; }
.hospital-account .modal-title { color: var(--account-ink); font-size: clamp(16px, 1.6vw, 19px); font-weight: 700; line-height: 1.25; }
.account-department { margin: 3px 0 0; color: var(--account-muted); font-size: 11px; }
.hospital-account .modal-body { padding: 16px 12px 24px; scrollbar-gutter: stable; }
.hospital-account .container { max-width: 1400px; }
.account-intro { margin-bottom: 14px; }
.account-eyebrow { color: var(--account-teal); text-transform: uppercase; letter-spacing: .1em; font-size: 11px; font-weight: 700; }
.account-intro h2 { margin: 5px 0; font-size: 18px; font-weight: 700; color: var(--account-ink); }
.account-intro p { margin: 0; max-width: 740px; font-size: 12px; color: var(--account-muted); line-height: 1.5; }
.hospital-account .card { border: 1px solid #dbe4eb; border-radius: 8px; box-shadow: none; overflow: visible; }
.hospital-account .card > .card-body { padding: 16px; }
.hospital-account .card .card { border-color: #dbe4eb !important; margin-bottom: 0; }
.hospital-account .header-card-cuenta { padding: 11px 14px; background: #f8fafc !important; border-color: #e3eaf0 !important; border-radius: 8px 12px 0 0; }
.header-card-cuenta h3 { font-size: 14px; font-weight: 700; color: var(--account-blue) !important; }
.account-section-help { margin: 4px 0 0; color: var(--account-muted); font-size: 12px; }
.account-search { margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #e3eaf0; }
.account-help { margin: 5px 0 0; font-size: 11px; color: var(--account-muted); }
.hospital-account .form-label { font-size: 12px; font-weight: 600; color: var(--account-ink); margin-bottom: 5px; }
.hospital-account .form-control { height: 28px; min-height: 28px; border: 1px solid #cbd7e0; border-radius: 4px; font-size: 12px; line-height: 18px; padding: 4px 7px; color: var(--account-ink); }
.hospital-account .form-control[readonly] { background: #f1f5f8; color: #526675; }
.hospital-account .form-control:focus { border-color: var(--account-teal); box-shadow: 0 0 0 3px #11758a20; }
.hospital-account :deep(.vs__dropdown-toggle) { min-height: 28px; border-color: #cbd7e0; border-radius: 4px; background: #fff; padding: 0 4px; }
.hospital-account :deep(.vs--single .vs__dropdown-toggle) { height: 28px; }
.hospital-account :deep(.vs__search), .hospital-account :deep(.vs__search:focus), .hospital-account :deep(.vs__selected) { font-size: 12px; line-height: 20px; margin-top: 2px; margin-bottom: 2px; }
.hospital-account :deep(.vs__search), .hospital-account :deep(.vs__search:focus) { padding: 0 3px; }
.hospital-account :deep(.vs__selected) { padding: 0 4px; }
.hospital-account :deep(.vs__actions) { padding: 2px 3px; }
.hospital-account .account-search .btn { min-height: 28px; padding: 3px 10px; line-height: 20px; }
.hospital-account :deep(.vs__dropdown-menu) { position: absolute; max-height: 200px; min-width: 0; font-size: 12px; border-color: #cbd7e0; box-shadow: 0 8px 20px #20374615; }
.hospital-account :deep(.vs__dropdown-option) { white-space: normal; overflow-wrap: anywhere; }
.hospital-account :deep(.vs__dropdown-option--highlight) { background: var(--account-blue); }
.hospital-account :deep(.vs__selected) { background: #eaf3f6; color: var(--account-blue); border-color: #d4e6ec; }
.hospital-account .btn-primary { background: var(--account-blue); border-color: var(--account-blue); border-radius: 7px; font-size: 12px; font-weight: 600; padding: 7px 12px; white-space: nowrap; }
.hospital-account .btn-primary:hover { background: #103f51; border-color: #103f51; }
.hospital-account .btn:focus-visible { outline: 3px solid #43a9bf; outline-offset: 3px; }
.hospital-account .btn-primary:disabled { opacity: .65; }
.hospital-account .alert { border-radius: 8px; font-size: 12px; line-height: 1.5; }
.hospital-account .mensaje-error { display: block; margin-top: 4px; color: #a82e3b; font-size: 11px; }
.account-actions { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding-top: 14px; border-top: 1px solid #e3eaf0; }
.account-actions p { margin: 0; max-width: 430px; color: var(--account-muted); font-size: 11px; line-height: 1.5; }
.account-submit { min-height: 36px; }
.btn-add-cuenta { margin-top: 2.5em; }
.btn_eliminar_user { margin-top: 24px; }
.hospital-account .alert { padding: 10px 14px; margin-bottom: 12px !important; }
.hospital-account .account-notice { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; background: #a62f3c; border: 1px solid #922735; color: #fff; }
.account-notice-message { display: flex; align-items: center; gap: 10px; flex: 1 1 280px; min-width: 0; color: #fff; font-size: 13px; line-height: 1.5; }
.account-notice-message > i { flex-shrink: 0; color: #fff; font-size: 19px; }
.account-notice-message strong { color: #fff; font-weight: 700; }
.account-notice-actions { display: flex; align-items: center; gap: 12px; max-width: 100%; }
.hospital-account .account-notice-actions .btn-primary { background: #fff; color: #852532; border-color: #fff; white-space: normal; font-size: 11px; padding: 6px 10px; }
.hospital-account .account-notice-actions .btn-primary:hover { background: #f9e9ec; border-color: #f9e9ec; }
.hospital-account .account-notice-actions .btn-close { position: static; flex-shrink: 0; padding: 6px; margin: 0; opacity: 1; }
.hospital-account .header-card-cuenta i, .hospital-account .account-search i, .hospital-account .account-actions i { font-size: 14px; }
.hospital-account :deep(.vs__open-indicator) { transform: scale(.8); }
.hospital-account :deep(.vs__clear) { transform: scale(.8); }
.hospital-account .mb-3 { margin-bottom: 12px !important; }
@media (max-width: 767px) {
    .hospital-account .modal-header { padding: 12px 14px; }
    .account-brand { gap: 12px; }
    .account-logo { width: 36px; height: 36px; }
    .account-institution { font-size: 12px; }
    .account-department { font-size: 12px; }
    .hospital-account .modal-body { padding: 14px 0; }
    .account-intro h2 { font-size: 17px; }
    .hospital-account .card > .card-body { padding: 12px; }
    .hospital-account .header-card-cuenta { padding: 10px 12px; }
    .hospital-account .card .row > [class*="col-md"] { margin-bottom: 10px; }
    .account-actions { align-items: stretch; flex-direction: column; gap: 12px; }
    .account-submit { width: 100%; }
    .btn_eliminar_user { margin-top: 0; }
}
</style>
