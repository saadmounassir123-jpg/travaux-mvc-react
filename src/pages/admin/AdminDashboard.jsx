import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function AdminDashboard({ user, setUser }) {
  const [stats, setStats] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadStats() {
      try {
        const res = await api.get('/admin/dashboard')
        if (active) setStats(res.data.stats)
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadStats()
    return () => { active = false }
  }, [])

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Tableau de bord</h1>

          {error && <div className="flash err">{error}</div>}
          {loading || !stats ? (
            <div className="card"><p className="muted">Chargement des statistiques...</p></div>
          ) : (
            <>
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
            </>
          )}
        </section>
      </main>
      <Footer />
    </>
  )
}

export default AdminDashboard
