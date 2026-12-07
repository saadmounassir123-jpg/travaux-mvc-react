import { useState, useEffect } from 'react'
import { Link, useParams } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function ReservationDetail({ user, setUser }) {
  const { id } = useParams()
  const [r, setR] = useState(null)
  const [missions, setMissions] = useState([])
  const [dispo, setDispo] = useState([])
  const [selectedWorker, setSelectedWorker] = useState('')
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  async function loadDetail() {
    setLoading(true)
    setError('')
    try {
      const res = await api.get(`/reservations/${id}`)
      const data = res.data
      setR(data.reservation)
      setMissions(data.missions || [])
      const workers = data.available_workers || []
      setDispo(workers)
      setSelectedWorker(workers.length > 0 ? String(workers[0].id) : '')
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadDetail()
  }, [id])

  async function handleAction(action) {
    setError('')
    setSuccess('')
    setBusy(true)
    try {
      let res
      if (action === 'payee' || action === 'impayee') {
        res = await api.post(`/reservations/${id}/payment`, { paye: action === 'payee' })
      } else {
        const endpointMap = {
          accepter: 'accept',
          refuser: 'refuse',
          annuler: 'cancel',
        }
        res = await api.post(`/reservations/${id}/${endpointMap[action]}`)
      }
      setSuccess(res.message || 'Action effectuée.')
      await loadDetail()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  async function handleAssign(e) {
    e.preventDefault()
    if (!selectedWorker) return
    setError('')
    setSuccess('')
    setBusy(true)
    try {
      const res = await api.post(`/reservations/${id}/assign`, { worker_id: Number(selectedWorker) })
      setR(res.data.reservation)
      setMissions(res.data.missions || [])
      const workers = res.data.available_workers || []
      setDispo(workers)
      setSelectedWorker(workers.length > 0 ? String(workers[0].id) : '')
      setSuccess(res.message || 'Ouvrier affecté.')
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
                    <p><b>Client :</b> {r.client_nom} ({r.client_tel})</p>
                    <p><b>Métier :</b> {r.metier} – {money(r.tarif_journalier)}/jour</p>
                    <p><b>Ouvriers demandés :</b> {r.nombre_ouvriers} (affectés : {r.nb_affectes})</p>
                  </div>
                  <div>
                    <p><b>Période :</b> {dateFr(r.date_debut)} → {dateFr(r.date_fin)}</p>
                    <p><b>Adresse :</b> {r.adresse}</p>
                    <p><b>Montant :</b> {money(r.montant)} {Boolean(r.paye) ? <span className="badge paye">payée</span> : <span className="badge a_payer">non payée</span>}</p>
                  </div>
                </div>
                {r.description && <p style={{ marginTop: '12px' }}><b>Description :</b><br />{r.description}</p>}

                {/* Boutons d'action selon le statut courant */}
                <div className="actions" style={{ marginTop: '16px' }}>
                  {r.statut === 'en_attente' && (
                    <>
                      <button className="btn small green" disabled={busy} onClick={() => handleAction('accepter')}>Accepter</button>
                      <button className="btn small red" disabled={busy} onClick={() => { if (window.confirm('Refuser cette réservation ?')) handleAction('refuser') }}>Refuser</button>
                    </>
                  )}
                  {['acceptee', 'affectee'].includes(r.statut) && (
                    <button className="btn small red" disabled={busy} onClick={() => { if (window.confirm('Annuler cette réservation ?')) handleAction('annuler') }}>Annuler</button>
                  )}
                  {!Boolean(r.paye) && !['refusee', 'annulee'].includes(r.statut) && (
                    <button className="btn small" disabled={busy} onClick={() => handleAction('payee')}>Marquer comme payée</button>
                  )}
                  {Boolean(r.paye) && (
                    <button className="btn small gray" disabled={busy} onClick={() => handleAction('impayee')}>Retirer le paiement</button>
                  )}
                </div>
              </div>

              {/* Section affectation ouvrier */}
              {['acceptee', 'affectee'].includes(r.statut) && Number(r.nb_affectes) < Number(r.nombre_ouvriers) && (
                <div className="card">
                  <h2>Affecter un ouvrier</h2>
                  {dispo.length === 0 ? (
                    <p className="flash err">Aucun ouvrier de ce métier n'est libre sur toute la période.</p>
                  ) : (
                    <form onSubmit={handleAssign} style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
                      <select style={{ maxWidth: '300px' }} value={selectedWorker} onChange={e => setSelectedWorker(e.target.value)}>
                        {dispo.map(w => <option key={w.id} value={w.id}>{w.nom}</option>)}
                      </select>
                      <button className="btn" type="submit" disabled={busy}>
                        {busy ? 'Affectation...' : 'Affecter'}
                      </button>
                    </form>
                  )}
                </div>
              )}

              {/* Tableau des missions */}
              {missions.length > 0 && (
                <div className="card table-wrap">
                  <h2>Missions</h2>
                  <table>
                    <thead><tr><th>Date</th><th>Ouvrier</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                      {missions.map((m, i) => (
                        <tr key={m.id || i}>
                          <td>{dateFr(m.date_mission)}</td><td>{m.ouvrier}</td>
                          <td><Badge statut={m.statut} /></td>
                          <td>{Boolean(m.remplace) ? 'Remplacement' : ''}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </>
          )}

          <p><Link to="/admin/reservations">← Retour</Link></p>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ReservationDetail
