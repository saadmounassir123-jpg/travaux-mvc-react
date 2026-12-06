import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

function Profile({ user, setUser }) {
  const navigate = useNavigate()
  const [form, setForm] = useState({
    nom: user?.nom ?? '',
    email: user?.email ?? '',
    telephone: user?.telephone ?? '',
    adresse: user?.adresse ?? '',
    password: '',
  })

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  function handleSubmit(e) {
    e.preventDefault()
    // Met à jour le nom dans l'état global de l'application
    setUser({ ...user, nom: form.nom })
    navigate('/client/dashboard')
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <div className="card narrow">
            <h1>Mon profil</h1>
            <form onSubmit={handleSubmit}>
              <div className="row"><label>Nom</label><input type="text" name="nom" value={form.nom} onChange={handleChange} required /></div>
              <div className="row"><label>Email (non modifiable)</label><input type="email" value={form.email} disabled /></div>
              <div className="row"><label>Téléphone</label><input type="text" name="telephone" value={form.telephone} onChange={handleChange} /></div>
              <div className="row"><label>Adresse</label><input type="text" name="adresse" value={form.adresse} onChange={handleChange} /></div>
              <div className="row"><label>Nouveau mot de passe (laisser vide pour ne pas changer)</label><input type="password" name="password" value={form.password} onChange={handleChange} /></div>
              <button className="btn" type="submit">Enregistrer</button>
            </form>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default Profile
