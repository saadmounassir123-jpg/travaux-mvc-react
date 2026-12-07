import { useState, useEffect } from 'react'
import { Link, useParams } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function ReservationShow({ user, setUser }) {
  const { id } = useParams()
  const [r, setR] = useState(null)
  const [missions, setMissions] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    let active = true
    async function loadDetail() {
      try {
        const res = await api.get(`/reservations/${id}`)
        if (active) {
          setR(res.data.reservation)
          setMissions(res.data.missions || [])
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadDetail()
    return () => { active = false }
  }, [id])

  async function handleCancel() {
    if (!window.confirm('Annuler cette réservation ?')) return
    setError('')
    setSuccess('')
    setBusy(true)
    try {
      const res = await api.post(`/reservations/${id}/cancel`)
      setR(res.data.reservation)
      setMissions([])
      setSuccess(res.message || 'Réservation annulée.')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          {loading ? (
            <div className="card"><p className="muted">Chargement de la réservation...</p></div>
          ) : r && (
            <>
              <h1>Réservation #{r.id} <Badge statut={r.statut} /></h1>

              <div className="card">
                <div className="grid2">
                  <div>
                    <p><b>Métier :</b> {r.metier}</p>
                    <p><b>Nombre d'ouvriers :</b> {r.nombre_ouvriers}</p>
                    <p><b>Période :</b> {dateFr(r.date_debut)} → {dateFr(r.date_fin)}</p>
                  </div>
                  <div>
                    <p><b>Adresse :</b> {r.adresse}</p>
                    <p><b>Montant :</b> {money(r.montant)} {Boolean(r.paye) ? <span className="badge actif">payée</span> : <span className="badge a_payer">non payée</span>}</p>
                  </div>
                </div>
                {r.description && <p style={{ marginTop: '12px' }}><b>Description :</b><br />{r.description}</p>}
                <div className="actions" style={{ marginTop: '16px' }}>
                  {r.statut === 'en_attente' && (
                    <Link className="btn small" to={`/reservation/edit/${r.id}`}>Modifier</Link>
                  )}
                  {['en_attente', 'acceptee', 'affectee'].includes(r.statut) && (
                    <button className="btn small red" onClick={handleCancel} disabled={busy}>
                      {busy ? 'Annulation...' : 'Annuler la réservation'}
                    </button>
                  )}
                </div>
              </div>

              {/* Tableau des missions affectées */}
              {missions.length > 0 && (
                <div className="card table-wrap">
                  <h2>Ouvriers affectés</h2>
                  <table>
                    <thead>
                      <tr><th>Date</th><th>Ouvrier</th><th>Statut</th><th></th></tr>
                    </thead>
                    <tbody>
                      {missions.map((m, i) => (
                        <tr key={m.id || i}>
                          <td>{dateFr(m.date_mission)}</td>
                          <td>{m.ouvrier}</td>
                          <td><Badge statut={m.statut} /></td>
                          <td>{Boolean(m.remplace) && <span className="badge a_remplacer">Ouvrier remplacé</span>}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </>
          )}

          <p><Link to="/client/dashboard">← Retour à mes réservations</Link></p>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ReservationShow
