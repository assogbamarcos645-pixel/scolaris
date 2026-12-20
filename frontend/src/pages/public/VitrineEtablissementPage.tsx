import React from 'react';
import { useParams, Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { MapPin, Phone, Mail, Users, School, CalendarDays, UserPlus } from 'lucide-react';

export const VitrineEtablissementPage: React.FC = () => {
  const { code = '' } = useParams();

  const { data, isLoading, isError } = useQuery({
    queryKey: ['vitrine-etablissement', code],
    queryFn: async () => (await api.get(`/public/etablissements/${encodeURIComponent(code)}/vitrine`)).data,
    enabled: Boolean(code),
  });

  if (isLoading) {
    return (
      <div className="min-h-[60vh] flex items-center justify-center">
        <Spinner size="lg" label="Chargement de la page de l'établissement..." />
      </div>
    );
  }

  if (isError || !data?.etablissement) {
    return (
      <div className="max-w-xl mx-auto py-20 px-4 text-center space-y-4">
        <h1 className="font-display text-2xl font-bold text-[#181b2e] dark:text-white">
          Établissement introuvable
        </h1>
        <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7]">
          Le code d&apos;établissement « {code} » ne correspond à aucune école active sur Scolaris.
        </p>
        <Link to="/">
          <Button>Retour à l&apos;accueil Scolaris</Button>
        </Link>
      </div>
    );
  }

  const etab = data.etablissement;
  const chiffres = data.chiffres || {};
  const niveaux: string[] = data.niveaux || [];
  const actualites: any[] = data.actualites || [];

  return (
    <div className="min-h-screen bg-[#faf6f3] dark:bg-[#0a0f24] py-12 px-4 sm:px-6">
      <div className="max-w-5xl mx-auto space-y-8">
        <div className="rounded-3xl bg-gradient-to-br from-[#0e1540] via-[#1c2378] to-[#2329A8] text-white p-8 sm:p-10 space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-4">
            <div className="space-y-2">
              <Badge variant="warning" size="sm">{etab.type?.toUpperCase()} · {etab.code}</Badge>
              <h1 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight">{etab.nom}</h1>
              <p className="text-sm text-indigo-100">{etab.devise}</p>
            </div>
            <div className="flex flex-wrap gap-2">
              <Link to={`/pre-inscription/${etab.code}`}>
                <Button className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none">
                  <UserPlus className="w-4 h-4" />
                  Préinscrire mon enfant
                </Button>
              </Link>
              <Link to="/connexion">
                <Button variant="outline" className="border-white/30 text-white hover:bg-white/10">
                  Espace connecté
                </Button>
              </Link>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-5 text-xs text-indigo-100 pt-2">
            {etab.ville && <span className="inline-flex items-center gap-1.5"><MapPin className="w-4 h-4 text-[#FF6624]" /> {etab.adresse || etab.ville}</span>}
            {etab.telephone && <span className="inline-flex items-center gap-1.5"><Phone className="w-4 h-4 text-[#EE9B29]" /> {etab.telephone}</span>}
            {etab.email && <span className="inline-flex items-center gap-1.5"><Mail className="w-4 h-4 text-emerald-300" /> {etab.email}</span>}
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <Card>
            <div className="flex items-center gap-3">
              <Users className="w-6 h-6 text-[#2329A8]" />
              <div>
                <p className="text-[11px] uppercase font-semibold text-[#5a607a]">Élèves inscrits</p>
                <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white">{chiffres.eleves ?? 0}</p>
              </div>
            </div>
          </Card>
          <Card>
            <div className="flex items-center gap-3">
              <School className="w-6 h-6 text-[#FF6624]" />
              <div>
                <p className="text-[11px] uppercase font-semibold text-[#5a607a]">Classes ouvertes</p>
                <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white">{chiffres.classes ?? 0}</p>
              </div>
            </div>
          </Card>
          <Card>
            <div className="flex items-center gap-3">
              <Users className="w-6 h-6 text-emerald-600" />
              <div>
                <p className="text-[11px] uppercase font-semibold text-[#5a607a]">Corps enseignant</p>
                <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white">{chiffres.enseignants ?? 0}</p>
              </div>
            </div>
          </Card>
        </div>

        {niveaux.length > 0 && (
          <Card title="Cycles & Niveaux enseignés">
            <div className="flex flex-wrap gap-2">
              {niveaux.map((n, i) => <Badge key={i} variant="info">{n}</Badge>)}
            </div>
          </Card>
        )}

        <Card title="Actualités & Prochains événements">
          {actualites.length === 0 ? (
            <p className="text-xs text-[#848aa3] py-4">Aucune actualité publique récente.</p>
          ) : (
            <div className="space-y-3">
              {actualites.map((act) => (
                <div key={act.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between gap-3">
                  <div>
                    <div className="flex items-center gap-2">
                      <CalendarDays className="w-4 h-4 text-[#FF6624]" />
                      <strong className="text-sm text-[#181b2e] dark:text-white">{act.titre}</strong>
                    </div>
                    {act.description && <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7] mt-1">{act.description}</p>}
                  </div>
                  <Badge variant="neutral" size="sm">{act.date_debut}</Badge>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>
    </div>
  );
};
