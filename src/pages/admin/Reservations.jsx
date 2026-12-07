import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

const statuts = ['en_attente', 'acceptee', 'affectee', 'en_cours', 'terminee', 'refusee', 'annulee']
const statusLabels = {
  en_attente: 'En attente', acceptee: 'Acceptée', affectee: 'Ouvrier affecté',
  en_cours: 'En cours', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée',
}

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Reservations({ user, setUser }) {
  const [reservations, setReservations] = useState([])
  const [filtre, setFiltre] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadReservations() {
      setLoading(true)
      setError('')
      try {
        const query = filtre ? `?statut=${encodeURIComponent(filtre)}` : ''
        const res = await api.get(`/reservations${query}`)
        if (active) setReservations(res.data.reservations || [])
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadReservations()
    return () => { active = false }
  }, [filtre])

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Réservations</h1>

          {error && <div className="flash err">{error}</div>}

          {/* Filtre par statut */}
          <div className="card" style={{ display: 'flex', gap: '10px', alignItems: 'center' }}>
            <label style={{ margin: 0 }}>Statut :</label>
            <select style={{ maxWidth: '220px' }} value={filtre} onChange={e => setFiltre(e.target.value)}>
              <option value="">Tous</option>
              {statuts.map(s => <option key={s} value={s}>{statusLabels[s]}</option>)}
            </select>
          </div>

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des réservations...</p>
            ) : reservations.length === 0 ? (
              <p>Aucune réservation trouvée.</p>
            ) : (
              <table>
                <thead>
                  <tr><th>N°</th><th>Client</th><th>Métier</th><th>Période</th><th>Ouvriers (affectés/demandés)</th><th>Montant</th><th>Statut</th><th></th></tr>
                </thead>
                <tbody>
                  {reservations.map(r => (
                    <tr key={r.id}>
                      <td>#{r.id}</td><td>{r.client_nom}</td><td>{r.metier}</td>
                      <td>{dateFr(r.date_debut)} → {dateFr(r.date_fin)}</td>
                      <td>{r.nb_affectes}/{r.nombre_ouvriers}</td>
                      <td>{money(r.montant)} {Boolean(r.paye) && <span className="badge paye">payée</span>}</td>
                      <td><Badge statut={r.statut} /></td>
                      <td><Link className="btn small" to={`/admin/reservation/${r.id}`}>Gérer</Link></td>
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

export default Reservations
