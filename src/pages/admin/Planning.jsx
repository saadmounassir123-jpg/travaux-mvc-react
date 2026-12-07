import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

const moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Planning({ user, setUser }) {
  const now = new Date()
  const [mois, setMois] = useState(now.getMonth() + 1)
  const [annee, setAnnee] = useState(now.getFullYear())
  const [missions, setMissions] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  async function loadPlanning(m = mois, a = annee) {
    setLoading(true)
    setError('')
    try {
      const res = await api.get(`/planning?mois=${m}&annee=${a}`)
      setMissions(res.data.missions || [])
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadPlanning(mois, annee)
  }, [])

  function handleShow(e) {
    e.preventDefault()
    loadPlanning(mois, annee)
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Planning général</h1>

          {error && <div className="flash err">{error}</div>}

          {/* Sélecteur de mois et année */}
          <form onSubmit={handleShow} className="card" style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' }}>
            <select style={{ maxWidth: '180px' }} value={mois} onChange={e => setMois(Number(e.target.value))}>
              {Array.from({ length: 12 }, (_, i) => i + 1).map(m => (
                <option key={m} value={m}>{moisNoms[m]}</option>
              ))}
            </select>
            <input type="number" value={annee} onChange={e => setAnnee(Number(e.target.value))} style={{ maxWidth: '110px' }} />
            <button className="btn" type="submit">Afficher</button>
          </form>

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement du planning...</p>
            ) : missions.length === 0 ? (
              <p>Aucune mission ce mois-ci.</p>
            ) : (
              <table>
                <thead>
                  <tr><th>Date</th><th>Ouvrier</th><th>Métier</th><th>Client</th><th>Réservation</th><th>Statut</th></tr>
                </thead>
                <tbody>
                  {missions.map((a, i) => (
                    <tr key={a.id || i}>
                      <td>{dateFr(a.date_mission)}</td><td>{a.ouvrier}</td><td>{a.metier}</td>
                      <td>{a.client_nom}</td>
                      <td><Link to={`/admin/reservation/${a.reservation_id}`}>#{a.reservation_id}</Link></td>
                      <td><Badge statut={a.statut} /></td>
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

export default Planning
