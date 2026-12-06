import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Header from '../components/Header'
import Footer from '../components/Footer'

// Comptes de démonstration pour simuler la connexion
const mockUsers = [
  { id: 1, nom: 'Admin Test', email: 'admin@test.com', password: 'admin123', role: 'admin' },
  { id: 2, nom: 'Client Test', email: 'client@test.com', password: 'client123', role: 'client' },
  { id: 3, nom: 'Ouvrier Test', email: 'ouvrier@test.com', password: 'ouvrier123', role: 'ouvrier' },
]

function Login({ user, setUser }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const navigate = useNavigate()

  function handleSubmit(e) {
    e.preventDefault()
    // Vérification des identifiants
    const found = mockUsers.find(u => u.email === email && u.password === password)
    if (found) {
      setUser(found)
      // Redirection selon le rôle
      if (found.role === 'admin') navigate('/admin/dashboard')
      else if (found.role === 'client') navigate('/client/dashboard')
      else navigate('/worker/planning')
    } else {
      setError('Email ou mot de passe incorrect.')
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <div className="auth-page">
        {/* Panneau visuel gauche */}
        <div className="auth-visual">
          <img src="/img/default.svg" alt="Espace client LocaOuvriers" loading="lazy" />
          <h2>Bienvenue sur LocaOuvriers</h2>
          <p>Location d'ouvriers qualifiés à la journée. Fiable, rapide, et garanti.</p>
          <div style={{ marginTop: '28px', display: 'flex', flexDirection: 'column', gap: '12px', textAlign: 'left' }}>
            {[['✅', 'Ouvriers vérifiés et assurés'], ['🔄', 'Remplacement garanti'], ['💰', 'Tarif clair à la journée']].map(([icon, text]) => (
              <div key={text} style={{ display: 'flex', alignItems: 'center', gap: '10px', color: 'rgba(255,255,255,.8)', fontSize: '14px' }}>
                <span style={{ fontSize: '20px' }}>{icon}</span> {text}
              </div>
            ))}
          </div>
          {/* Indication des comptes de démo */}
          <div style={{ marginTop: '20px', background: 'rgba(255,255,255,.1)', borderRadius: '10px', padding: '14px', textAlign: 'left', fontSize: '13px', color: 'rgba(255,255,255,.8)' }}>
            <strong style={{ color: 'var(--accent-light)' }}>Comptes de démo :</strong><br />
            admin@test.com / admin123<br />
            client@test.com / client123<br />
            ouvrier@test.com / ouvrier123
          </div>
        </div>

        {/* Formulaire de connexion */}
        <div className="auth-form-wrap">
          <div className="auth-form-inner">
            <h1>Se connecter</h1>
            <p className="auth-subtitle">Accédez à votre espace pour gérer vos réservations.</p>
            {error && <div className="flash err">{error}</div>}
            <form onSubmit={handleSubmit}>
              <div className="row">
                <label htmlFor="email-login">Adresse e-mail</label>
                <input id="email-login" type="email" value={email} onChange={e => setEmail(e.target.value)} required autoFocus placeholder="votre@email.com" />
              </div>
              <div className="row">
                <label htmlFor="pwd-login">Mot de passe</label>
                <input id="pwd-login" type="password" value={password} onChange={e => setPassword(e.target.value)} required placeholder="••••••••" />
              </div>
              <button className="btn accent" type="submit" style={{ width: '100%', justifyContent: 'center', marginTop: '8px' }}>Se connecter →</button>
            </form>
            <p className="muted" style={{ marginTop: '20px', textAlign: 'center' }}>
              Pas de compte ? <Link to="/auth/register">Inscrivez-vous gratuitement</Link><br />
              <small>Mot de passe oublié ? Contactez l'administrateur.</small>
            </p>
          </div>
        </div>
      </div>
      <Footer />
    </>
  )
}

export default Login
