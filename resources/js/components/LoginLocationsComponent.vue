<template>
  <section class="access-audit">
    <div class="audit-heading"><div><h1>Registro de accesos</h1><p>IP, usuario, unidades y sistema operativo registrado al iniciar sesión. Estamento actual según SIVEA. Horarios de Chile.</p></div><button type="button" class="btn btn-outline-primary btn-sm" @click="reload">Actualizar</button></div>
    <div class="audit-filters">
      <label>Desde<input v-model="from" type="date" class="form-control form-control-sm" @change="reload"></label>
      <label>Hasta<input v-model="to" type="date" class="form-control form-control-sm" @change="reload"></label>
      <label>Estado de ubicación<select v-model="status" class="form-select form-select-sm" @change="reload"><option value="">Todos</option><option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option></select></label>
    </div>
    <p v-if="error" class="alert alert-danger" role="alert">{{ error }}</p>
    <div class="table-responsive"><table ref="table" class="display audit-table" style="width:100%"><thead><tr><th>ID</th><th>Fecha</th><th>Nombre completo</th><th>RUN</th><th>Unidades</th><th>Estamento</th><th>IP</th><th>Estado</th><th>Sistema operativo</th><th>Creación del usuario</th><th>Creado por</th></tr></thead></table></div>
  </section>
  <ModalDesarrolloComponent />
  <ModalNewSoporteComponent />
</template>
<script>
import DataTable from 'datatables.net-dt';
import Pusher from 'pusher-js';
import 'datatables.net-dt/css/dataTables.dataTables.min.css';
import ModalDesarrolloComponent from './modals/ModalDesarrolloComponent.vue';
import ModalNewSoporteComponent from './modals/modalNewSoporteComponent.vue';
const statuses = {success: 'Ubicación obtenida', denied: 'Permiso denegado', unavailable: 'No disponible', timeout: 'Tiempo agotado', unsupported: 'Navegador incompatible', insecure: 'Requiere HTTPS'};
export default {
  components: { ModalDesarrolloComponent, ModalNewSoporteComponent },
  data() { return {from: '', to: '', status: '', statuses, error: ''}; },
  mounted() {
    this.latestAccessId = null;
    this.highlightedAccesses = new Map();
    this.highlightTimers = new Set();
    this.latestRequestedDraw = 0;
    const text = DataTable.render.text();
    this.auditTable = new DataTable(this.$refs.table, {
      processing: true, serverSide: true, searchDelay: 400, pageLength: 25,
      lengthMenu: [10, 25, 50, 100], order: [[1, 'desc']], autoWidth: false,
      ajax: async (data, callback) => {
        this.latestRequestedDraw = Number(data.draw);
        this.error = '';
        try {
          const response = await axios.get('/registro-accesos/data', {params: {...data, from: this.from || undefined, to: this.to || undefined, status: this.status || undefined}});
          if (this.realtimeDisposed || Number(data.draw) !== this.latestRequestedDraw) return;
          const now = Date.now();
          for (const row of response.data.data) {
            if (this.latestAccessId !== null && Number(row.id) > this.latestAccessId) {
              this.highlightedAccesses.set(String(row.id), now + 8000);
            }
          }
          this.latestAccessId = Math.max(this.latestAccessId ?? 0, Number(response.data.latest_id) || 0);
          callback(response.data);
        } catch (error) {
          if (this.realtimeDisposed || Number(data.draw) !== this.latestRequestedDraw) return;
          this.error = error.response?.status === 403 ? 'No tienes permiso para consultar los accesos.' : 'No se pudieron cargar los datos. Revisa las fechas o intenta nuevamente.';
          callback({draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: []});
        }
      },
      rowCallback: (row, data) => {
        const id = String(data.id);
        const remaining = (this.highlightedAccesses.get(id) || 0) - Date.now();
        row.classList.toggle('access-new', remaining > 0);
        if (remaining > 0) {
          const timer = setTimeout(() => {
            row.classList.remove('access-new');
            this.highlightedAccesses.delete(id);
            this.highlightTimers.delete(timer);
          }, remaining);
          this.highlightTimers.add(timer);
        }
      },
      columns: [
        {data: 'id'}, {data: 'logged_in_at', render: text},
        {data: 'nombre_completo', defaultContent: '', render: text}, {data: 'rut', defaultContent: '', render: text},
        {data: 'unidades', orderable: false, render: value => text.display(value === null ? 'Pendiente' : (value || []).map(unit => unit.nombre).join(', ') || 'Sin unidades')},
        {data: 'estamento', orderable: false, searchable: false, defaultContent: 'Sin estamento', render: text},
        {data: 'ip_address', render: text}, {data: 'location_status', render: value => text.display(statuses[value] || value)},
        {data: 'operating_system', defaultContent: 'Sin registro', render: text},
        {data: 'user_created_at', orderable: false, searchable: false, defaultContent: 'Sin registro', render: text},
        {data: 'user_created_by', orderable: false, searchable: false, defaultContent: 'Sin registro', render: text}
      ],
      language: {search: 'Buscar:', lengthMenu: 'Mostrar _MENU_ registros', info: '_START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Sin registros', infoFiltered: '(de _MAX_ registros)', emptyTable: 'No hay accesos registrados', zeroRecords: 'No se encontraron resultados', processing: 'Cargando...', paginate: {first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior'}}
    });
    this.connectRealtime();
  },
  beforeUnmount() {
    this.realtimeDisposed = true;
    clearTimeout(this.realtimeReloadTimer);
    this.highlightTimers.forEach(timer => clearTimeout(timer));
    this.highlightedAccesses.clear();
    this.pusher?.disconnect();
    this.auditTable?.destroy();
  },
  methods: {
    reload() { this.auditTable?.ajax.reload(); },
    async connectRealtime() {
      try {
        const {data} = await axios.get('/registro-accesos/realtime');
        if (this.realtimeDisposed || !data.key || !data.cluster) return;
        this.pusher = new Pusher(data.key, {
          cluster: data.cluster,
          forceTLS: true,
          enabledTransports: ['ws'],
          disableStats: true,
          channelAuthorization: {
            endpoint: '/broadcasting/auth',
            transport: 'ajax',
            headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''}
          }
        });
        this.pusher.subscribe('private-login-accesses').bind('login.recorded', () => {
          clearTimeout(this.realtimeReloadTimer);
          this.realtimeReloadTimer = setTimeout(() => this.auditTable?.ajax.reload(null, false), 300);
        });
        this.pusher.connection.bind('connected', () => this.auditTable?.ajax.reload(null, false));
      } catch (error) {
        console.error('No se pudo conectar el registro de accesos en tiempo real.', error);
      }
    }
  }
};
</script>
<style scoped>
.access-audit { padding: 20px; margin-bottom: 16px; border: 1px solid #d5e1e9; border-radius: 14px; background: #fff; color: #253e52; }
.audit-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
.audit-heading h1 { font-size: 20px; margin-bottom: 5px; }
.audit-heading p, .audit-note { font-size: 12px; color: #526779; }
.audit-filters { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 14px; }
.audit-filters label { font-size: 12px; display: grid; gap: 5px; }
.audit-table { font-size: 12px; }
.audit-table :deep(td) { vertical-align: top; }
.audit-table :deep(tr.access-new > td) {
  background-color: #d1fae5;
  box-shadow: none !important;
  color: #14532d !important;
  font-weight: 600;
  animation: new-access-highlight 8s ease-out forwards;
}
.audit-table :deep(tr.access-new > td:first-child) {
  border-left: 4px solid #059669;
  font-weight: 700;
}
@keyframes new-access-highlight {
  0%, 35% { background-color: #d1fae5; }
  100% { background-color: #f0fdf4; }
}
@media (prefers-reduced-motion: reduce) {
  .audit-table :deep(tr.access-new > td) { animation: none; }
}
</style>
