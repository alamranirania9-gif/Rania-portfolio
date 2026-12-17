export default class Computer {
  constructor() {
    this.score = 0;
    this.choice = "";
  }

  play() {
    const choices = ["pierre", "feuille", "ciseaux"];
    const index = Math.floor(Math.random() * choices.length);
    this.choice = choices[index];
  }

  incrementScore() {
    this.score++;
  }
}
