import { BookOpen, CheckCircle2, XCircle } from 'lucide-react';
import { Action, Heading, Layout, letter } from '../components/ui';
import type { ReviewQuestion, Simulation } from '../types';

export default function Review({ simulation, questions }: { simulation: Simulation; questions: ReviewQuestion[] }) {
    return <Layout title="Revisão de erros">
        <Heading title="Revisão de erros" description={`${simulation.notice} · ${questions.length} ${questions.length === 1 ? 'questão incorreta' : 'questões incorretas'}`} action={<Action href={`/simulados/${simulation.id}/resultado`} secondary>Voltar ao resultado</Action>} />
        <div className="review-list">{questions.map((question) => <section key={question.id} className="card padded">
            <div className="question-header"><span className="pill pill-brand">{question.subject}</span>{question.topic && <small>{question.topic}</small>}</div>
            <h2>Questão {question.position}</h2><p className="statement">{question.statement}</p>
            <ul className="review-options">
                {question.options.map((option) => {
                    const marked = option.position === question.choice;
                    const correct = option.position === question.correct;
                    return <li key={option.position} className={`review-option ${correct ? 'review-correct' : marked ? 'review-wrong' : ''}`}>
                        <span className="option-letter">{letter(option.position)}</span>
                        <div>{option.body}{correct && <small><CheckCircle2 size={15} /> Gabarito</small>}{marked && <small><XCircle size={15} /> Sua resposta</small>}</div>
                    </li>;
                })}
            </ul>
            <div className="explanation"><BookOpen size={19} /><div><strong>Explicação</strong><p>{question.explanation ?? 'Explicação indisponível para esta questão.'}</p></div></div>
        </section>)}</div>
    </Layout>;
}
