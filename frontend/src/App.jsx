import { BrowserRouter, Navigate, Routes, Route } from 'react-router-dom'
import Navbar from './components/Navbar.jsx'
import ProjectsList from './pages/ProjectsList'
import CreateProject from './pages/CreateProject'
import SectionSelection from './pages/SectionSelection'
import EditProject from './pages/EditProject'

function App() {
  return (
    <BrowserRouter>
      <div className="min-h-screen bg-[#F0F0E8]">
        <Navbar />
        <main className="max-w-5xl mx-auto px-6 py-10">
          <Routes>
            <Route path="/" element={<Navigate to="/projects" replace />} />
            <Route path="/projects" element={<ProjectsList />} />
            <Route path="/projects/new" element={<CreateProject />} />
            <Route path="/projects/:id/select" element={<SectionSelection />} />
            <Route path="/projects/:id/edit" element={<EditProject />} />
          </Routes>
        </main>
      </div>
    </BrowserRouter>
  )
}

export default App
