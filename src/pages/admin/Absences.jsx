import { useState } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

const initialAbsences = [
  {
    id: 1, date_absence: '2026-11-14', ouvrier: 'Hassan Benali', metier: 'Électricien',
    motif: 'Maladie', mission_id: 5, reservation_id: 2, mission_statut: 'a_remplacer',
    remplacant: null, candidats: [{ id: 7, nom: 'Omar Tahiri' }],
    justifiee: false, retenue: 150,
  },
  {
    id: 2, date_absence: '2026-11-10', ouvrier: 'Rachid Tazi', metier: 'Jardinier',
    motif: '', mission_id: null, reservation_id: null, mission_statut: null,
    remplacant: null, candidats: [], justifiee: true, retenue: 0,
  },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Absences({ user, setUser }) {
  const [absences, setAbsences] = useState(initialAbsences)

  // Bascule le statut justifiée/non justifiée
  function toggleJustify(id) {
    setAbsences(absences.map(a => a.id === id ? { ...a, justifiee: !a.justifiee } : a))
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Absences et remplacements</h1>
          <p className="muted">Quand un ouvrier déjà en mission est absent, choisissez un remplaçant libre du même métier. Une absence non justifiée = retenue (salaire ÷ 30) sur le salaire du mois.</p>

          <div className="card table-wrap">
            {absences.length === 0 ? <p>Aucune absence enregistrée.</p> : (
              <table>
                <thead>
                  <tr><th>Date</th><th>Ouvrier absent</th><th>Motif</th><th>Mission</th><th>Remplacement</th><th>Justifiée / Retenue</th></tr>
                </thead>
                <tbody>
                  {absences.map(a => (
                    <tr key={a.id}>
                      <td>{dateFr(a.date_absence)}</td>
                      <td>{a.ouvrier}<br /><span className="muted">{a.metier}</span></td>
                      <td>{a.motif}</td>
                      <td>
                        {a.mission_id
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
                                  <select>{a.candidats.map(c => <option key={c.id}>{c.nom}</option>)}</select>
                                  <button className="btn small">Remplacer</button>
                                </div>
                              )
                              : <span className="badge a_remplacer">Aucun ouvrier libre : contactez le client</span>
                            : '—'
                        }
                      </td>
                      <td>
                        {a.justifiee
                          ? <span className="badge paye">Justifiée</span>
                          : <span className="badge a_payer">Non justifiée</span>}
                        {' – '}{money(a.retenue)}<br />
                        <button
                          className={`btn small ${a.justifiee ? 'gray' : 'green'}`}
                          onClick={() => toggleJustify(a.id)}
                        >
                          {a.justifiee ? 'Marquer non justifiée' : 'Marquer justifiée'}
                        </button>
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
