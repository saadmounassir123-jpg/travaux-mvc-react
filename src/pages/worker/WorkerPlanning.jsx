import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

const today = new Date().toISOString().split('T')[0]
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function WorkerPlanning({ user, setUser }) {
  const [worker, setWorker] = useState(null)
  const [missions, setMissions] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [busyId, setBusyId] = useState(null)

  useEffect(() => {
    let active = true
    async function loadPlanning() {
      try {
        const res = await api.get('/worker/planning')
        if (active) {
          setWorker(res.data.worker)
          setMissions(res.data.missions || [])
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadPlanning()
    return () => { active = false }
  }, [])

  async function handleStart(id) {
    setError('')
    setSuccess('')
    setBusyId(id)
    try {
      const res = await api.post(`/assignments/${id}/start`)
      setMissions(res.data.missions || [])
      setSuccess(res.message || 'Mission démarrée.')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusyId(null)
    }
  }

  async function handleFinish(id) {
    if (!window.confirm('Confirmer la fin de la mission ?')) return
    setError('')
    setSuccess('')
    setBusyId(id)
    try {
      const res = await api.post(`/assignments/${id}/finish`)
      setMissions(res.data.missions || [])
      setSuccess(res.message || 'Mission terminée.')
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
          <h1>Mon planning</h1>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          {/* Infos de l'ouvrier */}
          {worker && (
            <div className="card">
              <p><b>{worker.nom}</b> – {worker.metier}{worker.specialites ? ` (${worker.specialites})` : ''}</p>
              <p className="muted">Vous ne choisissez ni les prix ni les clients : les missions vous sont affectées par l'administrateur.</p>
            </div>
          )}

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement de votre planning...</p>
            ) : missions.length === 0 ? (
              <p>Aucune mission pour le moment.</p>
            ) : (
              <table>
                <thead>
                  <tr><th>Date</th><th>Client</th><th>Adresse</th><th>Travail à faire</th><th>Statut</th><th>Pointage</th></tr>
                </thead>
                <tbody>
                  {missions.map(m => (
                    <tr key={m.id}>
                      <td>
                        {dateFr(m.date_mission)}
                        {m.date_mission === today && <b> (aujourd'hui)</b>}
                      </td>
                      <td>{m.client_nom}<br /><span className="muted">{m.client_tel}</span></td>
                      <td>{m.adresse}</td>
                      <td>{m.description}</td>
                      <td>
                        <Badge statut={m.statut} />
                        {Boolean(m.remplace) && <><br /><span className="muted">(mission de remplacement)</span></>}
                      </td>
                      <td>
                        {m.date_mission === today && m.statut === 'planifiee' && (
                          <button className="btn small green" onClick={() => handleStart(m.id)} disabled={busyId === m.id}>
                            {busyId === m.id ? '...' : 'Début de mission'}
                          </button>
                        )}
                        {m.statut === 'en_cours' && (
                          <button className="btn small" onClick={() => handleFinish(m.id)} disabled={busyId === m.id}>
                            {busyId === m.id ? '...' : 'Fin de mission'}
                          </button>
                        )}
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

export default WorkerPlanning
