import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

// Statistiques mockées du tableau de bord admin
const stats = {
  total: 48, en_attente: 5, en_mission: 12, dispo: 18,
  abs_jour: 2, a_remplacer: 1, clients: 34,
  ca_mois: 85600, sal_net: 42000, sal_ret: 3200,
}

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function AdminDashboard({ user, setUser }) {
  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Tableau de bord</h1>

          {/* Statistiques opérationnelles */}
          <div className="stats">
            <div className="stat"><b>{stats.total}</b>Réservations totales</div>
            <div className="stat"><b>{stats.en_attente}</b>En attente</div>
            <div className="stat"><b>{stats.en_mission}</b>Ouvriers en mission aujourd'hui</div>
            <div className="stat"><b>{stats.dispo}</b>Ouvriers disponibles aujourd'hui</div>
            <div className="stat"><b>{stats.abs_jour}</b>Absences aujourd'hui</div>
            <div className="stat"><b>{stats.a_remplacer}</b>Missions à remplacer</div>
            <div className="stat"><b>{stats.clients}</b>Clients inscrits</div>
          </div>

          {/* Statistiques financières */}
          <div className="stats">
            <div className="stat"><b>{money(stats.ca_mois)}</b>Chiffre d'affaires du mois (réservations payées)</div>
            <div className="stat"><b>{money(stats.sal_net)}</b>Salaires nets du mois (fiches générées)</div>
            <div className="stat"><b>{money(stats.sal_ret)}</b>Retenues du mois</div>
          </div>

          {/* Alerte si des missions sont à remplacer */}
          {stats.a_remplacer > 0 && (
            <div className="flash err">
              Il y a {stats.a_remplacer} mission(s) à remplacer. <Link to="/absence">Traiter les absences</Link>
            </div>
          )}
        </section>
      </main>
      <Footer />
    </>
  )
}

export default AdminDashboard
