import { Player } from "./Player.js";
import Computer from "./Computer.js";

export class Game {
  constructor(player = new Player("Joueur"), computer = new Computer()) {
    this.player = player;
    this.computer = computer;
    this.rounds = 0;
  }

  playRound(choice) {
    this.player.play(choice);
    this.computer.play();
    const winner = this.determineWinner(this.player.choice, this.computer.choice);
    this.updateScore(winner);
    this.rounds++;
    return winner;
  }

  determineWinner(playerChoice, computerChoice) {
    if (playerChoice === computerChoice) return "draw";

    // chaque clé bat sa valeur
    const beats = { pierre: "ciseaux", ciseaux: "feuille", feuille: "pierre" };
    return beats[playerChoice] === computerChoice ? "player" : "computer";
  }

  updateScore(winner) {
    if (winner === "player") this.player.incrementScore();
    if (winner === "computer") this.computer.incrementScore();
  }

  resetGame() {
    this.player.score = 0;
    this.player.choice = "";
    this.computer.score = 0;
    this.computer.choice = "";
    this.rounds = 0;
  }
}
