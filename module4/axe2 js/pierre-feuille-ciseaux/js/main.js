import { Player } from "./Player.js";
import Computer from "./Computer.js";
import { Game } from "./Game.js";
import { displayScore, displayChoices, displayResult, displayRounds } from "./interface.js";

const player = new Player("Karim");
const computer = new Computer();
const game = new Game(player, computer);

function updateInterface(winner) {
  displayScore(player, computer);
  displayChoices(player, computer);
  displayResult(winner);
  displayRounds(game.rounds);
}

document.querySelectorAll(".choice").forEach((button) => {
  button.addEventListener("click", () => {
    const winner = game.playRound(button.dataset.choice);
    updateInterface(winner);
  });
});

document.querySelector("#reset").addEventListener("click", () => {
  game.resetGame();
  updateInterface();
});
