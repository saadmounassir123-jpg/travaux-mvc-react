import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

const trades = [
  { id: 1, nom: 'Jardinier' }, { id: 2, nom: 'Plombier' },
  { id: 3, nom: 'Électricien' }, { id: 4, nom: 'Peintre' },
  { id: 5, nom: 'Agent de sécurité' },
]

// Données pour le mode édition
const mockWorker = { id: 1, nom: 'Hassan Benali', telephone: '0612345678', email: 'hassan@test.com', trade_id: 3, salaire_mensuel: 4500, specialites: '', statut: 'actif' }

function WorkerForm({ user, setUser }) {
  const { id } = useParams()
  const navigate = useNavigate()
  const isEdit = !!id // true si on est en mode modification

  const [form, setForm] = useState(isEdit ? { ...mockWorker, password: '' } : {
    nom: '', telephone: '', email: '', password: '', trade_id: '', salaire_mensuel: '', specialites: '', statut: 'actif'
  })

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  function handleSubmit(e) {
    e.preventDefault()
    navigate('/admin/workers')
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <div className="card">
            <h1>{isEdit ? "Modifier l'ouvrier" : 'Nouvel ouvrier'}</h1>
            <form onSubmit={handleSubmit}>
              <div className="grid2">
                <div className="row"><label>Nom complet</label><input type="text" name="nom" value={form.nom} onChange={handleChange} required /></div>
                <div className="row"><label>Téléphone</label><input type="text" name="telephone" value={form.telephone} onChange={handleChange} /></div>
                <div className="row">
                  <label>Email (identifiant de connexion)</label>
                  {/* L'email n'est pas modifiable en mode édition */}
                  <input type="email" name="email" value={form.email} onChange={handleChange} disabled={isEdit} required={!isEdit} />
                </div>
                <div className="row">
                  <label>Mot de passe {isEdit ? '(vide = inchangé)' : '(6 car. min.)'}</label>
                  <input type="password" name="password" value={form.password} onChange={handleChange} required={!isEdit} />
                </div>
                <div className="row">
                  <label>Métier</label>
                  <select name="trade_id" value={form.trade_id} onChange={handleChange} required>
                    {trades.map(t => <option key={t.id} value={t.id}>{t.nom}</option>)}
                  </select>
                </div>
                <div className="row"><label>Salaire mensuel (DH)</label><input type="number" step="0.01" min="1" name="salaire_mensuel" value={form.salaire_mensuel} onChange={handleChange} required /></div>
              </div>
              <div className="row"><label>Spécialités</label><input type="text" name="specialites" value={form.specialites} onChange={handleChange} /></div>
              {isEdit && (
                <div className="row">
                  <label>Statut</label>
                  <select name="statut" value={form.statut} onChange={handleChange}>
                    <option value="actif">Actif</option>
                    <option value="inactif">Inactif</option>
                  </select>
                </div>
              )}
              <button className="btn" type="submit">Enregistrer</button>
              <Link className="btn gray" to="/admin/workers" style={{ marginLeft: '10px' }}>Annuler</Link>
            </form>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default WorkerForm
