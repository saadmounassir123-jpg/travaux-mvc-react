import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import { useState } from 'react'

import Home from './pages/Home'
import Login from './pages/Login'
import Register from './pages/Register'
import ClientDashboard from './pages/client/ClientDashboard'
import ReservationForm from './pages/client/ReservationForm'
import ReservationShow from './pages/client/ReservationShow'
import Profile from './pages/client/Profile'
import AdminDashboard from './pages/admin/AdminDashboard'
import Reservations from './pages/admin/Reservations'
import ReservationDetail from './pages/admin/ReservationDetail'
import Workers from './pages/admin/Workers'
import WorkerForm from './pages/admin/WorkerForm'
import Trades from './pages/admin/Trades'
import Clients from './pages/admin/Clients'
import Planning from './pages/admin/Planning'
import Absences from './pages/admin/Absences'
import Salaries from './pages/admin/Salaries'
import Ads from './pages/admin/Ads'
import WorkerPlanning from './pages/worker/WorkerPlanning'
import WorkerAbsences from './pages/worker/WorkerAbsences'
import WorkerSalaries from './pages/worker/WorkerSalaries'

function App() {
  // Utilisateur connecté : null = non connecté, sinon { id, nom, email, role }
  const [user, setUser] = useState(null)

  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<Home user={user} setUser={setUser} />} />
        <Route path="/auth/login" element={<Login user={user} setUser={setUser} />} />
        <Route path="/auth/register" element={<Register user={user} setUser={setUser} />} />

        {/* Pages client */}
        <Route path="/client/dashboard" element={<ClientDashboard user={user} setUser={setUser} />} />
        <Route path="/reservation/create" element={<ReservationForm user={user} setUser={setUser} />} />
        <Route path="/reservation/create/:tradeId" element={<ReservationForm user={user} setUser={setUser} />} />
        <Route path="/reservation/show/:id" element={<ReservationShow user={user} setUser={setUser} />} />
        <Route path="/client/profile" element={<Profile user={user} setUser={setUser} />} />

        {/* Pages admin */}
        <Route path="/admin/dashboard" element={<AdminDashboard user={user} setUser={setUser} />} />
        <Route path="/admin/reservations" element={<Reservations user={user} setUser={setUser} />} />
        <Route path="/admin/reservation/:id" element={<ReservationDetail user={user} setUser={setUser} />} />
        <Route path="/admin/workers" element={<Workers user={user} setUser={setUser} />} />
        <Route path="/admin/worker_form" element={<WorkerForm user={user} setUser={setUser} />} />
        <Route path="/admin/worker_form/:id" element={<WorkerForm user={user} setUser={setUser} />} />
        <Route path="/admin/trades" element={<Trades user={user} setUser={setUser} />} />
        <Route path="/admin/clients" element={<Clients user={user} setUser={setUser} />} />
        <Route path="/admin/planning" element={<Planning user={user} setUser={setUser} />} />
        <Route path="/absence" element={<Absences user={user} setUser={setUser} />} />
        <Route path="/salary" element={<Salaries user={user} setUser={setUser} />} />
        <Route path="/ad" element={<Ads user={user} setUser={setUser} />} />

        {/* Pages ouvrier */}
        <Route path="/worker/planning" element={<WorkerPlanning user={user} setUser={setUser} />} />
        <Route path="/worker/absences" element={<WorkerAbsences user={user} setUser={setUser} />} />
        <Route path="/worker/salaries" element={<WorkerSalaries user={user} setUser={setUser} />} />

        {/* Redirection si page inconnue */}
        <Route path="*" element={<Navigate to="/" />} />
      </Routes>
    </BrowserRouter>
  )
}

export default App
