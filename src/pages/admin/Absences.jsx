import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Absences({ user, setUser }) {
  const [absences, setAbsences] = useState([])
  const [selectedReplacements, setSelectedReplacements] = useState({})
  const [loading, setLoading] = useState(true)
  const [busyId, setBusyId] = useState(null)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  function initReplacementChoices(list) {
    const next = {}
    list.forEach(a => {
      if (a.candidats && a.candidats.length > 0) {
        next[a.id] = String(a.candidats[0].id)
      }
    })
    setSelectedReplacements(next)
  }

  useEffect(() => {
    let active = true
    async function loadAbsences() {
      try {
        const res = await api.get('/absences')
        if (active) {
          const list = res.data.absences || []
          setAbsences(list)
          initReplacementChoices(list)
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadAbsences()
    return () => { active = false }
  }, [])

  async function handleValidate(id) {
    setError('')
    setSuccess('')
    setBusyId(id)
    try {
      const res = await api.post(`/absences/${id}/validate`)
      const list = res.data.absences || []
      setAbsences(list)
      initReplacementChoices(list)
      setSuccess(res.message || 'Absence validée.')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusyId(null)
    }
  }

  async function handleRefuse(id) {
    setError('')
    setSuccess('')
    setBusyId(id)
    try {
      const res = await api.post(`/absences/${id}/refuse`)
      const list = res.data.absences || []
      setAbsences(list)
      initReplacementChoices(list)
      setSuccess(res.message || 'Absence refusée.')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusyId(null)
    }
  }

  async function handleReplace(id) {
    const remplacantId = Number(selectedReplacements[id] || 0)
    if (!remplacantId) return
    setError('')
    setSuccess('')
    setBusyId(id)
    try {
      const res = await api.post(`/absences/${id}/replace`, { remplacant_id: remplacantId })
      const list = res.data.absences || []
      setAbsences(list)
      initReplacementChoices(list)
      setSuccess(res.message || 'Remplaçant affecté.')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusyId(null)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Absences et remplacements</h1>
          <p className="muted">Quand un ouvrier déjà en mission est absent, choisissez un remplaçant libre du même métier. Une absence non justifiée = retenue (salaire ÷ 30) sur le salaire du mois.</p>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des absences...</p>
            ) : absences.length === 0 ? <p>Aucune absence enregistrée.</p> : (
              <table>
                <thead>
                  <tr><th>Date</th><th>Ouvrier absent</th><th>Motif</th><th>Mission</th><th>Remplacement</th><th>Validation / Retenue</th></tr>
                </thead>
                <tbody>
                  {absences.map(a => (
                    <tr key={a.id}>
                      <td>{dateFr(a.date_absence)}</td>
                      <td>{a.ouvrier}<br /><span className="muted">{a.metier}</span></td>
                      <td>{a.motif || '—'}</td>
                      <td>
                        {Boolean(a.mission_id)
                          ? <Link to={`/admin/reservation/${a.reservation_id}`}>Réservation #{a.reservation_id}</Link>
                          : <span className="muted">Aucune mission</span>}
                      </td>
                      <td>
                        {a.remplacant
                          ? <span>Remplacé par <b>{a.remplacant}</b></span>
                          : a.mission_statut === 'a_remplacer'
                            ? a.candidats.length > 0
                              ? (
                                <div style={{ display: 'flex', gap: '4px' }}>
                                  <select
                                    value={selectedReplacements[a.id] || ''}
                                    onChange={e => setSelectedReplacements({ ...selectedReplacements, [a.id]: e.target.value })}
                                  >
                                    {a.candidats.map(c => <option key={c.id} value={c.id}>{c.nom}</option>)}
                                  </select>
                                  <button className="btn small" disabled={busyId === a.id} onClick={() => handleReplace(a.id)}>
                                    Remplacer
                                  </button>
                                </div>
                              )
                              : <span className="badge a_remplacer">Aucun ouvrier libre : contactez le client</span>
                            : '—'
                        }
                      </td>
                      <td>
                        <div style={{ marginBottom: '6px' }}>
                          <Badge statut={a.statut || (a.justifiee ? 'validee' : 'en_attente')} />
                          {' – '}{money(a.retenue)}
                        </div>
                        <div className="actions">
                          {a.statut !== 'validee' && (
                            <button className="btn small green" disabled={busyId === a.id} onClick={() => handleValidate(a.id)}>
                              Valider
                            </button>
                          )}
                          {a.statut !== 'refusee' && (
                            <button className="btn small red" disabled={busyId === a.id} onClick={() => handleRefuse(a.id)}>
                              Refuser
                            </button>
                          )}
                        </div>
                      </td>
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

export default Absences
