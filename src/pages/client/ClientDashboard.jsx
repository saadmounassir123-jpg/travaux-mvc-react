import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function ClientDashboard({ user, setUser }) {
  const [reservations, setReservations] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadReservations() {
      try {
        const res = await api.get('/reservations')
        if (active) setReservations(res.data.reservations || [])
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadReservations()
    return () => { active = false }
  }, [])

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          {/* Bannière de bienvenue */}
          <div className="client-hero">
            <img className="client-hero-img" src="/img/default.svg" alt="Mon espace client" loading="lazy" />
            <div>
              <h1>👋 Bonjour, {user?.nom ?? 'Client'}</h1>
              <p>Gérez toutes vos réservations d'ouvriers depuis votre tableau de bord.</p>
            </div>
          </div>

          <p><Link className="btn accent" to="/reservation/create">+ Nouvelle réservation</Link></p>

          {error && <div className="flash err">{error}</div>}

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement de vos réservations...</p>
            ) : reservations.length === 0 ? (
              <div style={{ textAlign: 'center', padding: '40px 20px' }}>
                <div style={{ fontSize: '60px', marginBottom: '16px' }}>📋</div>
                <h3 style={{ color: 'var(--primary)', marginBottom: '8px' }}>Aucune réservation pour l'instant</h3>
                <p className="muted" style={{ marginBottom: '20px' }}>Faites votre première réservation et bénéficiez d'un ouvrier qualifié dès demain.</p>
                <Link className="btn accent" to="/reservation/create">Réserver maintenant →</Link>
              </div>
            ) : (
              <table>
                <thead>
                  <tr><th>N°</th><th>Métier</th><th>Période</th><th>Ouvriers</th><th>Montant</th><th>Statut</th><th></th></tr>
                </thead>
                <tbody>
                  {reservations.map(r => (
                    <tr key={r.id}>
                      <td>#{r.id}</td>
                      <td>{r.metier}</td>
                      <td>{dateFr(r.date_debut)} → {dateFr(r.date_fin)}</td>
                      <td>{r.nombre_ouvriers}</td>
                      <td>{money(r.montant)} {Boolean(r.paye) && <span className="badge actif">payée</span>}</td>
                      <td><Badge statut={r.statut} /></td>
                      <td><Link className="btn small" to={`/reservation/show/${r.id}`}>Détails</Link></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ClientDashboard
