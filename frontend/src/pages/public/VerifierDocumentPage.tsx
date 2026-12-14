import React from 'react';
import { useParams, Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { parentService, DocumentVerificationData } from '../../services/parentService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import {
  ShieldCheck,
  ShieldAlert,
  School,
  User,
  Calendar,
  FileText,
  ArrowLeft,
  CheckCircle,
} from 'lucide-react';

export const VerifierDocumentPage: React.FC = () => {
  const { jeton } = useParams<{ jeton: string }>();

  const { data, isLoading, isError, error } = useQuery<DocumentVerificationData>({
    queryKey: ['verifier-document', jeton],
    queryFn: () => parentService.verifierDocument(jeton || ''),
    enabled: Boolean(jeton),
    retry: false,
  });

  if (isLoading) {
    return (
      <div className="min-h-screen bg-slate-50 flex flex-col items-center justify-center p-4">
        <Spinner size="lg" />
        <p className="text-xs text-slate-500 mt-3 font-medium">
          Vérification cryptographique du document en cours...
        </p>
      </div>
    );
  }

  const isValide = data?.statut ? data.statut === 'valide' : Boolean(data?.valide);
  const reference = (data as any)?.numero || data?.reference || jeton;
  const classeLabel = (data as any)?.classe || data?.eleve?.classe;
  const etablissementInfo = data?.etablissement?.ville || (data?.etablissement as any)?.code;

  return (
    <div className="min-h-screen bg-slate-50 flex flex-col justify-between py-10 px-4 sm:px-6 lg:px-8">
      <div className="max-w-xl mx-auto w-full space-y-6">
        {/* En-tête de marque Scolaris */}
        <div className="text-center">
          <div className="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-primary-600 text-white font-black text-xl mb-3 shadow-sm">
            S
          </div>
          <h1 className="text-xl font-black text-slate-900 tracking-tight">Scolaris Authentification</h1>
          <p className="text-xs text-slate-500 mt-1">
            Service public de vérification des certificats, attestations et documents scolaires.
          </p>
        </div>

        {/* Résultat du contrôle */}
        {isError || !isValide ? (
          <div className="bg-white border border-red-200 rounded-2xl shadow-sm p-6 text-center space-y-4">
            <div className="w-16 h-16 rounded-full bg-red-50 text-red-600 flex items-center justify-center mx-auto">
              <ShieldAlert className="w-8 h-8" />
            </div>

            <div>
              <h2 className="text-lg font-bold text-red-900">Document Non Authentifié ou Révoqué</h2>
              <p className="text-xs text-slate-600 mt-1.5 max-w-md mx-auto leading-relaxed">
                {(error as any)?.message ||
                  data?.message ||
                  "Le jeton numérique scanné ne correspond à aucun document scolaire valide émis par un établissement certifié, ou ce document a fait l'objet d'une révocation administrative."}
              </p>
            </div>

            <div className="pt-4 border-t border-slate-100 flex justify-center">
              <Link to="/connexion">
                <Button variant="outline" size="sm">
                  <ArrowLeft className="w-3.5 h-3.5" />
                  Retour à l'accueil
                </Button>
              </Link>
            </div>
          </div>
        ) : (
          <div className="bg-white border border-emerald-200 rounded-2xl shadow-sm overflow-hidden">
            {/* Bannière de conformité */}
            <div className="bg-emerald-600 p-6 text-white text-center">
              <div className="w-14 h-14 rounded-full bg-white/20 text-white flex items-center justify-center mx-auto mb-3 backdrop-blur-xs">
                <ShieldCheck className="w-8 h-8" />
              </div>
              <Badge variant="success" className="bg-emerald-500/80 text-white border-none text-xs px-3 py-1">
                Document Officiel Conforme
              </Badge>
              <h2 className="text-lg font-bold mt-2">Authenticité Certifiée</h2>
              <p className="text-xs text-emerald-100 mt-1">
                Réf : <span className="font-mono font-semibold">{reference}</span>
              </p>
            </div>

            {/* Corps du document certifié */}
            <div className="p-6 space-y-5 text-xs">
              {/* Informations Document */}
              <div className="space-y-2">
                <span className="text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                  Nature de la pièce
                </span>
                <div className="p-3 bg-slate-50 border border-slate-200/60 rounded-xl space-y-1">
                  <div className="flex justify-between">
                    <span className="text-slate-600">Type de document :</span>
                    <span className="font-bold text-slate-900 capitalize">
                      {data?.type?.replace('_', ' ') || 'Document scolaire officiel'}
                    </span>
                  </div>
                  {data?.date_emission && (
                    <div className="flex justify-between">
                      <span className="text-slate-600">Date d'émission :</span>
                      <span className="font-semibold text-slate-800">{data.date_emission}</span>
                    </div>
                  )}
                </div>
              </div>

              {/* Informations Élève */}
              {data?.eleve && (
                <div className="space-y-2">
                  <span className="text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                    Titulaire du document
                  </span>
                  <div className="p-3 bg-slate-50 border border-slate-200/60 rounded-xl space-y-1">
                    <div className="flex justify-between">
                      <span className="text-slate-600">Nom & Prénoms :</span>
                      <span className="font-bold text-slate-900">
                        {data.eleve.nom} {data.eleve.prenoms}
                      </span>
                    </div>
                    {data.eleve.matricule && (
                      <div className="flex justify-between">
                        <span className="text-slate-600">Matricule national :</span>
                        <span className="font-mono font-bold text-slate-800">{data.eleve.matricule}</span>
                      </div>
                    )}
                    {classeLabel && (
                      <div className="flex justify-between">
                        <span className="text-slate-600">Classe :</span>
                        <span className="font-semibold text-slate-800">{classeLabel}</span>
                      </div>
                    )}
                  </div>
                </div>
              )}

              {/* Établissement émetteur */}
              {data?.etablissement && (
                <div className="space-y-2">
                  <span className="text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                    Établissement émetteur
                  </span>
                  <div className="p-3 bg-slate-50 border border-slate-200/60 rounded-xl space-y-1">
                    <div className="flex justify-between">
                      <span className="text-slate-600">Établissement :</span>
                      <span className="font-bold text-slate-900">{data.etablissement.nom}</span>
                    </div>
                    {etablissementInfo && (
                      <div className="flex justify-between">
                        <span className="text-slate-600">Code / Ville :</span>
                        <span className="font-semibold text-slate-800">{etablissementInfo}</span>
                      </div>
                    )}
                  </div>
                </div>
              )}

              <div className="pt-3 border-t border-slate-100 flex justify-center">
                <Link to="/connexion">
                  <Button variant="outline" size="sm">
                    <ArrowLeft className="w-3.5 h-3.5" />
                    Accéder à Scolaris
                  </Button>
                </Link>
              </div>
            </div>
          </div>
        )}
      </div>

      <footer className="text-center text-[11px] text-slate-400 mt-8">
        Plateforme Scolaris · Système de signature et vérification numérique sécurisé.
      </footer>
    </div>
  );
};
